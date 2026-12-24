const byId = id => document.getElementById(id);
const statuses = {new:'Новая', confirmed:'Подтверждена', cancelled:'Отменена'};
let user = null;
let rooms = [];
let listVersion = 0;

function finishSession(message = '') {
  localStorage.removeItem('token');
  user = null;
  resetAi();
  listVersion++;
  byId('bookings').replaceChildren();
  byId('search-results').replaceChildren();
  byId('workspace').hidden = true;
  byId('login-screen').hidden = false;
  byId('login-message').textContent = message;
  byId('password').value = '';
}

function setRoomOptions(items) {
  const select = byId('room_id');
  const previous = select.value;
  select.replaceChildren(new Option('Выберите помещение', ''));
  for (const room of items) {
    select.add(new Option(room.name + ' (' + room.capacity + ' мест)', room.id));
  }
  if (items.some(room => String(room.id) === previous)) select.value = previous;
}

async function openWorkspace(sessionUser) {
  user = sessionUser;
  byId('login-screen').hidden = true;
  byId('workspace').hidden = false;
  byId('session-user').textContent = user.name + (user.role === 'admin' ? ' (администратор)' : ' (организатор)');
  byId('filters').reset();
  byId('booking-form').reset();
  byId('availability').textContent = '';
  byId('booking-error').textContent = '';
  byId('status-message').textContent = '';
  await loadBookings();
}

async function loadBookings() {
  const version = ++listVersion;
  const query = new URLSearchParams(new FormData(byId('filters')));
  query.set('sort','-id');
  query.set('limit','100');
  try {
    const [availableRooms, bookings] = await Promise.all([
      api('/api/rooms'), api('/api/bookings?' + query),
    ]);
    if (!user || version !== listVersion) return;
    if (rooms !== availableRooms && byId('room_id').options.length < 2) setRoomOptions(availableRooms);
    rooms = availableRooms;
    byId('list-message').textContent = bookings.length ? '' : 'Заявок нет.';
    const rows = bookings.map(booking => {
      const row = document.createElement('tr');
      const room = rooms.find(room => room.id === booking.room_id);
      for (const text of [booking.title, room?.name ?? booking.room_id,
        booking.starts_at.replace('T',' '), booking.ends_at.replace('T',' '), statuses[booking.status]]) {
        row.insertCell().textContent = text;
      }
      const controls = row.insertCell();
      addSummaryButton(controls, booking.id);
      if (user.role === 'admin') {
        if (booking.status === 'new') addAction(controls, 'Подтвердить', () => changeBooking(booking.id, 'PATCH', {status:'confirmed'}));
        addAction(controls, 'Удалить', () => {
          if (confirm('Удалить заявку?')) changeBooking(booking.id, 'DELETE');
        });
      }
      return row;
    });
    byId('bookings').replaceChildren(...rows);
  } catch (error) {
    if (user && version === listVersion) byId('list-message').textContent = error.message;
  }
}

function addAction(cell, label, action) {
  const button = document.createElement('button');
  button.type = 'button';
  button.textContent = label;
  button.addEventListener('click', action);
  cell.append(button);
}

async function changeBooking(id, method, body) {
  try {
    await api('/api/bookings/' + id, {method, body});
    byId('status-message').textContent = method === 'DELETE' ? 'Заявка удалена.' : 'Заявка подтверждена.';
    await loadBookings();
  } catch (error) {
    byId('status-message').textContent = error.message;
  }
}

byId('login-form').addEventListener('submit', async event => {
  event.preventDefault();
  try {
    const session = await api('/api/auth/login', {method:'POST', body:Object.fromEntries(new FormData(event.currentTarget))});
    localStorage.setItem('token', session.token);
    byId('password').value = '';
    setRoomOptions([]);
    await openWorkspace(session.user);
  } catch (error) {
    byId('login-message').textContent = error.message;
  }
});

byId('logout').addEventListener('click', async () => {
  try {
    await api('/api/auth/logout', {method:'POST'});
    finishSession('Вы вышли из системы.');
  } catch (error) {
    if (user) byId('status-message').textContent = error.message;
  }
});

byId('filters').addEventListener('submit', event => {
  event.preventDefault();
  loadBookings();
});

for (const field of ['starts_at','ends_at']) {
  byId(field).addEventListener('change', () => {
    byId('availability').textContent = '';
    setRoomOptions(rooms);
  });
}

byId('free-rooms').addEventListener('click', async () => {
  const period = {starts_at:byId('starts_at').value, ends_at:byId('ends_at').value};
  try {
    const free = await api('/api/rooms?' + new URLSearchParams(period));
    setRoomOptions(free);
    byId('availability').textContent = 'Свободных помещений: ' + free.length;
  } catch (error) {
    byId('availability').textContent = error.message;
  }
});

byId('booking-form').addEventListener('submit', async event => {
  event.preventDefault();
  const data = Object.fromEntries(new FormData(event.currentTarget));
  data.room_id = Number(data.room_id);
  byId('booking-error').textContent = '';
  try {
    await api('/api/bookings', {method:'POST', body:data});
    byId('booking-form').reset();
    setRoomOptions(rooms);
    byId('availability').textContent = '';
    byId('filters').reset();
    byId('status-message').textContent = 'Заявка создана.';
    await loadBookings();
  } catch (error) {
    byId('booking-error').textContent = Object.values(error.fields || {}).join(' ') || error.message;
  }
});

if (localStorage.getItem('token')) {
  api('/api/auth/me').then(openWorkspace).catch(error => {
    if (localStorage.getItem('token')) byId('login-message').textContent = error.message;
  });
}
