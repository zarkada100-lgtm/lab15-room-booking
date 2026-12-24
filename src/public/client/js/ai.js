const aiOutput = document.getElementById('ai-text');
let aiRequest = 0;

function resetAi() {
  aiRequest++;
  aiOutput.textContent = '';
  document.getElementById('ask-form').reset();
}

async function showAi(button, path, body) {
  const request = ++aiRequest;
  const token = localStorage.getItem('token');
  button.disabled = true;
  aiOutput.textContent = 'Готовлю ответ...';
  try {
    const data = await api(path, {method: 'POST', body});
    if (request !== aiRequest || token !== localStorage.getItem('token')) return;
    aiOutput.textContent = data.summary ?? data.answer;
    if (data.sources?.length) {
      aiOutput.textContent += '\nЗаявки: ' + data.sources.map(item => '#' + item.id).join(', ');
    }
  } catch (error) {
    if (request === aiRequest && token === localStorage.getItem('token')) {
      aiOutput.textContent = error.message;
    }
  } finally {
    button.disabled = false;
  }
}

document.getElementById('ask-form').addEventListener('submit', event => {
  event.preventDefault();
  const form = event.currentTarget;
  showAi(form.querySelector('button'), '/api/ai/ask', {question: form.elements.question.value});
});

function addSummaryButton(cell, id) {
  const button = document.createElement('button');
  button.type = 'button';
  button.textContent = 'Резюме';
  button.addEventListener('click', () => showAi(button, '/api/bookings/' + id + '/ai/summary'));
  cell.append(button);
}
