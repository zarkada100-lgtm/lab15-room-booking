document.addEventListener('DOMContentLoaded', () => {
  const form=document.getElementById('search-form');
  let generation=0;
  form.addEventListener('submit',async event=>{
    event.preventDefault(); const own=++generation;
    const sessionToken=localStorage.getItem('token');
    const output=document.getElementById('search-results');output.textContent='Ищу…';
    try {
      const query=new URLSearchParams(new FormData(form));
      const data=await api('/api/search?'+query);
      if(own!==generation||sessionToken!==localStorage.getItem('token'))return;
      output.replaceChildren();
      const info=document.createElement('p');
      info.textContent=`Найдено: ${data.total}. ${data.engine==='postgres'?'Запасной поиск по названию заявки.':'Полнотекстовый поиск.'}`;
      output.append(info);
      if(data.message){const p=document.createElement('p');p.textContent=data.message;output.append(p);}
      for(const row of data.results){
        const article=document.createElement('article');article.className='card';
        for(const field of ['title','room_name','description']){
          const p=document.createElement('p');
          if(row.highlight?.[field]){
            // Сначала разбираю фрагмент, затем копирую только текст и mark.
            const parsed=new DOMParser().parseFromString(row.highlight[field],'text/html');
            function copy(node,parent){
              if(node.nodeType===Node.TEXT_NODE){parent.append(document.createTextNode(node.textContent));return;}
              if(node.nodeType!==Node.ELEMENT_NODE)return;
              const target=node.tagName==='MARK'?document.createElement('mark'):parent;
              if(target!==parent)parent.append(target);
              for(const child of node.childNodes)copy(child,target);
            }
            for(const node of parsed.body.childNodes)copy(node,p);
          }else p.textContent=row[field]||'';
          article.append(p);
        }
        const detail=document.createElement('p');detail.textContent=`${row.room_name}, ${row.starts_at}, ${row.status}`;
        article.append(detail);output.append(article);
      }
    }catch(error){if(own===generation)output.textContent=error.message;}
  });
  document.getElementById('logout').addEventListener('click',()=>{
    generation++;document.getElementById('search-results').replaceChildren();form.reset();
  });
});
