(()=>{
    const nav=document.getElementById('admin-nav');
    const phone=matchMedia('(max-width: 950px)');
    const sync=()=>{nav.open=!phone.matches};
    sync();
    phone.addEventListener('change',sync);
    document.addEventListener('click',e=>{
        const trigger=e.target.closest('[data-dialog]');
        if(trigger) document.getElementById(trigger.dataset.dialog)?.showModal();
        if(e.target.closest('[data-dismiss]'))e.target.closest('dialog')?.close();
        if(phone.matches&&!nav.contains(e.target))nav.open=false;
    });
    document.addEventListener('keydown',e=>{
        if(e.key==='Escape'&&phone.matches)nav.open=false;
    });
    document.querySelector('dialog[data-reopen]')?.showModal();
    for(const table of document.querySelectorAll('table.data-grid')){
        const headings=Array.from(table.tHead.rows[0].cells,cell=>cell.textContent.trim());
        for(const row of table.tBodies[0].rows){
            Array.from(row.cells).forEach((cell,i)=>cell.dataset.label=headings[i]);
        }
        table.classList.add('labelled');
    }
    const search=document.querySelector('[data-search]');
    const filter=document.querySelector('[data-filter]');
    if(search&&filter){
        const rows=[...document.querySelectorAll('[data-key]')];
        const fold=s=>s.trim().toLowerCase().replace(/[أإآ]/g,'ا').replace(/ة/g,'ه').replace(/[َُِّْـ]/g,'');
        const update=()=>{
            let count=0;
            for(const row of rows){
                row.hidden=!fold(row.dataset.key).includes(fold(search.value))||!!(filter.value&&filter.value!==row.dataset.kind);
                if(!row.hidden)count++;
            }
            document.querySelector('[data-count]').textContent=count+' من '+rows.length;
        };
        search.addEventListener('input',update);
        search.addEventListener('keydown',e=>{if(e.key==='Enter')e.preventDefault()});
        filter.addEventListener('change',update);
        update();
    }
    document.addEventListener('invalid',e=>{
        const row=e.target.closest('[data-key]');
        if(row?.hidden){search.value=filter.value='';search.dispatchEvent(new Event('input'))}
        const details=e.target.closest('details');
        if(details)details.open=true;
        const dialog=e.target.closest('dialog');
        if(dialog&&!dialog.open&&!document.querySelector('dialog[open]'))dialog.showModal();
    },true);
})();
