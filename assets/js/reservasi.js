(() => {
    const form = document.getElementById('form-booking');
    if (!form) return;
    const el = id => document.getElementById(id);
    const start = form.elements.start_date, end = form.elements.end_date;
    const qtys = Array.from(form.querySelectorAll('.cr-qty'));
    const money = v => new Intl.NumberFormat('id-ID', {style:'currency',currency:'IDR',maximumFractionDigits:0}).format(Number(v));
    let generation = 0, controller = null;
    const setStatus = (msg, type = '') => { el('hasil-stok').className = 'cr-stock' + (type ? ' cr-stock-' + type : ''); el('hasil-stok').textContent = msg; };
    function updateSelected() {
        const target = el('cr-selected'); target.replaceChildren();
        for (const input of qtys) {
            if (Number(input.value) <= 0 || !Number.isInteger(Number(input.value))) continue;
            const row = document.createElement('div'), name = document.createElement('span'), qty = document.createElement('strong');
            row.className='cr-summary-line'; name.textContent=input.dataset.name; qty.textContent='× '+input.value; row.append(name,qty); target.append(row);
        }
        if (!target.children.length) { const p=document.createElement('p'); p.className='cr-small'; p.textContent='Belum ada pilihan.'; target.append(p); }
    }
    function invalidate() {
        generation++; if(controller) controller.abort();
        el('btn-cek-stok').disabled=false;
        ['cr-days','cr-subtotal','cr-delivery','cr-total'].forEach(id=>el(id).textContent='—');
        setStatus('Cek kembali ketersediaan setelah mengubah pilihan.');
        updateSelected();
    }
    function syncPickup() {
        const delivery=form.elements.pickup_method.value==='doorstep_delivery';
        el('row-alamat').hidden=!delivery; form.elements.delivery_address.required=delivery;
        form.elements.delivery_address.minLength=delivery?10:0;
    }
    function syncDates() { end.min=start.value || start.min; }
    function syncPayment() { const ch=form.querySelector('[name=payment_channel]:checked'); if(ch) form.elements.payment_method.value=ch.dataset.method; }
    form.addEventListener('input', e => { if (e.target===start || e.target===end || e.target.classList.contains('cr-qty')) { syncDates(); invalidate(); } });
    form.addEventListener('change', e => { if (e.target.name==='pickup_method') {syncPickup(); invalidate();} if(e.target.name==='payment_channel') syncPayment(); });
    form.querySelectorAll('[data-delta]').forEach(btn=>btn.addEventListener('click',()=>{
        const input=btn.parentElement.querySelector('input'); const next=(Number(input.value)||0)+Number(btn.dataset.delta);
        input.value=String(Math.max(0,Math.min(Number(input.max),next))); invalidate();
    }));
    el('cr-search').addEventListener('input',e=>{
        const q=e.target.value.toLocaleLowerCase('id-ID').trim(); let visible=0;
        form.querySelectorAll('[data-product]').forEach(row=>{row.hidden=!row.dataset.product.toLocaleLowerCase('id-ID').includes(q); if(!row.hidden) visible++;});
        el('cr-no-results').hidden=visible!==0;
    });
    el('btn-cek-stok').addEventListener('click',async()=>{
        if (!start.reportValidity() || !end.reportValidity()) return;
        for(const q of qtys) { if(!q.checkValidity()) {setStatus('Ada jumlah yang tidak valid. Periksa pilihan barang.','error'); return;} }
        if(!qtys.some(q=>Number(q.value)>0)){setStatus('Pilih minimal satu perlengkapan atau paket.','error');return;}
        if(controller) controller.abort(); controller=new AbortController(); const current=++generation;
        const params=new URLSearchParams({start_date:start.value,end_date:end.value,pickup_method:form.elements.pickup_method.value});
        qtys.forEach(q=>{if(Number(q.value)>0) params.append(q.name,q.value);});
        const button=el('btn-cek-stok'); button.disabled=true; setStatus('Memeriksa stok dan biaya…');
        try {
            const response=await fetch(form.dataset.stockUrl+'?'+params.toString(),{signal:controller.signal,credentials:'same-origin',headers:{Accept:'application/json'}});
            const result=await response.json(); if(current!==generation)return;
            if(!response.ok||!result.success){setStatus(result.message||'Pengecekan gagal. Silakan coba lagi.','error');return;}
            el('cr-days').textContent=result.hari+' hari'; el('cr-subtotal').textContent=money(result.subtotal); el('cr-delivery').textContent=money(result.delivery_fee); el('cr-total').textContent=money(result.total);
            setStatus(result.ok?'Stok tersedia untuk periode ini.':'Stok tidak mencukupi. Ubah tanggal atau jumlah barang.',result.ok?'ok':'error');
            const list=document.createElement('ul'); (result.barang||[]).forEach(item=>{const li=document.createElement('li');li.textContent=`${item.nama}: tersedia ${item.tersedia}, dibutuhkan ${item.dibutuhkan}${item.cukup?' ✓':' — tidak cukup'}`; list.append(li);}); el('hasil-stok').append(list);
        } catch(err) {if(current===generation&&err.name!=='AbortError')setStatus('Gagal terhubung ke server. Coba lagi.','error');}
        finally{if(current===generation)button.disabled=false;}
    });
    form.addEventListener('submit',e=>{syncPayment();if(!qtys.some(q=>Number(q.value)>0)){e.preventDefault();setStatus('Pilih minimal satu perlengkapan atau paket.','error');el('hasil-stok').scrollIntoView({block:'center'});}});
    syncPickup(); syncDates(); syncPayment(); updateSelected();
})();
