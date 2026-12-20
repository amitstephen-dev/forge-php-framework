const basePath = document.body?.dataset.basePath || '';
const appUrl = (path) => `${basePath}/${String(path).replace(/^\\/+/, '')}`;
document.querySelector('#api-test')?.addEventListener('click', async () => {
  const out=document.querySelector('#api-result'); out.textContent='Requesting…';
  try {
    const token=await fetch(appUrl('/csrf'),{credentials:'same-origin'}).then(r=>r.json());
    const res=await fetch(appUrl('/api/v1/echo'),{method:'POST',credentials:'same-origin',headers:{'Content-Type':'application/json','Accept':'application/json','X-CSRF-Token':token.csrf},body:JSON.stringify({name:'Framework test'})});
    out.textContent=JSON.stringify(await res.json(),null,2);
  } catch(e) { out.textContent='Request failed. Check the server and database configuration.'; }
});
