document.addEventListener('submit',e=>{const form=e.target;if(form.dataset.confirm&&!confirm(form.dataset.confirm))e.preventDefault();});
document.querySelectorAll('[data-filter]').forEach(input=>{input.addEventListener('input',()=>{const target=document.querySelector(input.dataset.filter);if(!target)return;const term=input.value.toLocaleLowerCase('fr');target.querySelectorAll('tbody tr').forEach(row=>row.hidden=!row.textContent.toLocaleLowerCase('fr').includes(term));});});

document.addEventListener('submit', (event) => { const message = event.target.dataset.confirm; if (message && !window.confirm(message)) event.preventDefault(); });
