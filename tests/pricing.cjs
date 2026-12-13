const assert = require('node:assert/strict');
const fs = require('node:fs');
const view = fs.readFileSync(__dirname + '/../app/src/Domains/Pricing/views/index.php','utf8');
const script = view.slice(view.indexOf('const root ='),view.indexOf('})();'));
for (const en of [true,false]) {
    const offers = {
        local:{group:'seo',cycle:'month',cents:35000,includes:[]},
        biz:{group:'seo',cycle:'month',cents:69000,includes:['audit']},
        audit:{group:'audit',cycle:'once',cents:99000,includes:[]},
        web:{group:'web',cycle:'once',cents:189000,includes:[]},
        app:{group:'app',cycle:'quote',cents:null,includes:[]}
    };
    const element = () => ({addEventListener(k,f){this[k]=f},replaceChildren(){},append(){}});
    const boxes = Object.keys(offers).map((value,id)=>{
        Object.assign(offers[value],{id,name:value});
        return {...element(),value};
    });
    const nodes = {};
    const root = {querySelectorAll:()=>boxes,querySelector:k=>nodes[k]??=element()};
    const document = {querySelector:()=>root,createElement:element};
    Function('document','offers','en',script.replace(/\}\)\(\);\s*$/,''))(document,offers,en);
    for(const box of boxes){box.checked=true;box.change()}
    assert.equal(boxes[0].checked,false);
    const totals = () => ['once','month'].map(k=>nodes['#ip-'+k].textContent.replace(/\D/g,''));
    assert.deepEqual(totals(),['189000','69000']);
    assert.match(decodeURIComponent(nodes['.ip-cta'].href),/audit \((included|incluido)\)/);
    boxes[1].checked=false;
    boxes[1].change();
    assert.deepEqual(totals(),['288000','000']);
    nodes.button.click();
    assert.deepEqual(totals(),['000','000']);
}
