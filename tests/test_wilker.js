// node tests/test_wilker.js
const fs = require('node:fs');
const vm = require('node:vm');
const assert = require('node:assert/strict');
const path = require('node:path');
const root = path.join(__dirname, '..');
const mapping = fs.readFileSync(path.join(root, 'config/wilker.php'), 'utf8');
const entries = [...mapping.matchAll(/^\s*'([^']+)'\s*=>\s*\['[^']+', '([^']+)'\]/gm)];
assert.equal(entries.length, 7);
const options = [{value:'',dataset:{}}].concat(entries.map(([,value,bg])=>({value,dataset:{bg:fs.existsSync(path.join(root,bg))?bg:'assets/images/bg_luar.webp'}})));
const events = {};
const selector = {options, selectedIndex:0, get value(){return this.options[this.selectedIndex].value}, addEventListener(name,fn){events[name]=fn}};
const label={textContent:''}, body={style:{}};
const document = {body,getElementById:id=>id==='pilihWilker'?selector:label};
const window = {addEventListener:(n,fn)=>events[n]=fn};
vm.runInNewContext(fs.readFileSync(path.join(root,'assets/js/wilker.js'),'utf8'),{document,window});
assert.equal(label.textContent,'Pilih wilayah kerja');
for (let i=1;i<options.length;i++) {
    selector.selectedIndex=i; events.change();
    assert.equal(label.textContent,options[i].value);
    assert.ok(body.style.backgroundImage.includes(options[i].dataset.bg));
}
selector.selectedIndex=1; events.pageshow();
assert.equal(label.textContent,options[1].value);
assert.ok(body.style.backgroundImage.includes('kantor_induk.webp'));
console.log('PASS: penggantian foto & label untuk 7 wilker, serta pageshow.');
