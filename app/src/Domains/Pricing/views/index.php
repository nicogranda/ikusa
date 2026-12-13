<style>
#ik-prices{--orange:var(--brand-color,#e74722);max-width:1220px;margin:auto;padding:150px 5% 110px;color:#191918;line-height:1.45}
#ik-prices *{box-sizing:border-box}
#ik-prices h1{font-size:clamp(38px,6vw,80px);letter-spacing:-.05em;line-height:1.05;margin:18px 0 32px;color:inherit}
#ik-prices h2{color:inherit;font-size:23px;margin:0 0 18px}
#ik-prices .ip-grid{display:grid;grid-template-columns: minmax(0,2fr) minmax(285px,1fr);gap:30px;align-items:start}
#ik-prices label{display:grid;grid-template-columns:auto 1fr auto;gap:14px;cursor:pointer;padding:22px 14px;border-top:1px solid #ddd;margin:0;font-size:17px}
#ik-prices label:has(:checked){background:#fff1ea;box-shadow:inset 3px 0 var(--orange)}
#ik-prices input{width:19px;height:19px;accent-color:var(--orange);margin:3px 0}
#ik-prices small{font-size:14px;display:block;font-weight:400;opacity:.82;margin-top:5px}
#ik-prices aside{background:#191918;color:white;padding:28px;position:sticky;top:95px;max-height:calc(100vh - 110px);overflow:auto}
#ik-prices output{display:block;color:white;font-size:32px;margin-bottom:16px}
#ik-prices a{color:inherit;text-decoration:underline}
#ik-prices .ip-cta{display:block;text-align:center;padding:14px;background:var(--orange);color:white;text-decoration:none;margin-top:20px;font-weight:400}
#ik-prices button{background:none;color:inherit;border:0;text-decoration:underline;cursor:pointer;padding:12px 0}
#ik-prices ul{padding-left:18px;font-size:14px}
#ik-prices .ip-jump{display:none}
@media(max-width:800px){
#ik-prices .ip-grid{display:block}
#ik-prices label{grid-template-columns:auto 1fr}
#ik-prices label strong{grid-column:2}
#ik-prices aside{position:static;max-height:none;scroll-margin-top:100px}
#ik-prices .ip-jump{display:block;position:sticky;top:74px;background:#191918;color:white;padding:12px;z-index:2}
}
</style>
<main id="ik-prices">
<a href="<?= $en ? '/es/precios' : '/en/pricing' ?>" hreflang="<?= $en ? 'es' : 'en' ?>"><?= $en ? 'Español' : 'English' ?></a>
<h1><?= $t('Calcula tu presupuesto','Build your estimate') ?><span style="color:var(--orange)">.</span></h1>
<?php if (!$offers): ?>
<p><?= $t('Las tarifas aún no están disponibles. Solicita una propuesta para tu proyecto.','Rates are currently unavailable. Request a custom proposal.') ?></p>
<a href="/es/contacto"><?= $t('Hablemos de tu proyecto','Discuss your project') ?></a>
<?php else: ?>
<p><?= $t('Puedes combinar servicios. Elige un solo plan por familia de SEO, publicidad o web.','Combine services and select one plan each for SEO, ads or web design.') ?></p>
<a class="ip-jump" href="#ip-summary"><?= $t('Ver estimación','View estimate') ?> ↓</a>
<div class="ip-grid">
<div>
<?php foreach ($offers as $key => $offer): ?>
<label>
<input type="checkbox" value="<?= $h($key) ?>">
<span><b><?= $h($offer['name']) ?></b><small><?= $h($offer['scope']) ?></small>
<?php foreach ($offer['includes'] as $child): ?>
<small><?= $t('Incluye','Includes') ?> · <?= $h($offers[$child]['name']) ?></small>
<?php endforeach ?>
</span>
<strong><?= $offer['cents'] === null ? $t('A consultar','On request') :
$t('Desde ','From ') . number_format($offer['cents']/100, $offer['cents']%100 ? 2 : 0, $en ? '.' : ',', $en ? ',' : '.') . ' €' ?>
<small><?= $offer['cycle'] === 'month' ? $t('al mes','monthly') : ($offer['cycle'] === 'once' ? $t('pago único','one-time') : '') ?></small></strong>
</label>
<?php endforeach ?>
</div>
<aside id="ip-summary">
<h2><?= $t('Tu estimación','Your estimate') ?></h2>
<div aria-live="polite">
<?= $t('Pago único','One-time') ?><output id="ip-once"></output>
<?= $t('Cuota mensual','Monthly') ?><output id="ip-month"></output>
<ul></ul>
</div>
<small><?= $t('Importes orientativos sin IVA ni inversión publicitaria. Los servicios a consultar se presupuestan aparte.','Estimates exclude VAT and ad spend. Services on request are quoted separately.') ?></small>
<a class="ip-cta" href="/es/contacto"><?= $t('Solicitar por WhatsApp','Request via WhatsApp') ?></a>
<button type="button"><?= $t('Borrar selección','Clear selection') ?></button>
</aside>
</div>
<script>
(() => {
const offers = <?= json_encode($offers, JSON_HEX_TAG | JSON_THROW_ON_ERROR) ?>;
const en = <?= $en ? 'true' : 'false' ?>;
const root = document.querySelector('#ik-prices');
const boxes = [...root.querySelectorAll('input')];
const money = cents => new Intl.NumberFormat(en ? 'en-IE' : 'es-ES',
    {style:'currency', currency:'EUR'}).format(cents/100);

function update(changed) {
    if (changed?.checked) {
        for (const box of boxes) {
            if (box !== changed && offers[box.value].group === offers[changed.value].group)
                box.checked = false;
        }
    }
    const selected = boxes.filter(box => box.checked).map(box => box.value);
    const covered = new Set();
    function visit(key, seen) {
        if (seen.has(key)) return;
        seen.add(key);
        for (const child of offers[key].includes) {
            if (seen.has(child)) continue;
            covered.add(child);
            visit(child, seen);
        }
    }
    for (const key of selected) if (!covered.has(key)) visit(key, new Set());
    const totals = {once:0, month:0};
    const lines = [en ? 'I would like a proposal.' : 'Me gustaría recibir una propuesta.'];
    const list = root.querySelector('ul');
    list.replaceChildren();
    for (const key of selected) {
        const item = offers[key];
        let note = '';
        if (covered.has(key)) note = en ? ' (included)' : ' (incluido)';
        else if (item.cents === null) note = en ? ' (on request)' : ' (a consultar)';
        else totals[item.cycle] += item.cents;
        const li = document.createElement('li');
        li.textContent = item.name + note;
        list.append(li);
        lines.push('#' + item.id + ' ' + li.textContent);
    }
    for (const cycle of ['once','month']) {
        const value = money(totals[cycle]);
        root.querySelector('#ip-' + cycle).textContent = value;
        const label = cycle === 'month' ? (en ? 'Monthly' : 'Mensual') : (en ? 'One-time' : 'Pago único');
        if (selected.length) lines.push(label + ' · ' + value);
    }
    root.querySelector('.ip-cta').href = 'https://wa.me/34600142663?text=' + encodeURIComponent(lines.join('\n'));
}
boxes.forEach(box => box.addEventListener('change', () => update(box)));
root.querySelector('button').addEventListener('click', () => {
    boxes.forEach(box => box.checked = false);
    update();
});
update();
})();
</script>
<?php endif ?>
</main>
