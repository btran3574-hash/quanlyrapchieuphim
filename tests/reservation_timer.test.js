const assert = require('assert');
const fs = require('fs');
const path = require('path');
const vm = require('vm');
const source = fs.readFileSync(path.join(__dirname,'..','assets','js','reservation_timer.js'),'utf8');
let now = 100000;
let tick;
const timer = {dataset:{now:'500000',expires:'1100000'},textContent:''};
const buttons = [{disabled:false},{disabled:false}];
vm.runInNewContext(source, {
  document:{getElementById:()=>timer,querySelectorAll:()=>buttons},
  Date:{now:()=>now},setInterval:fn=>{tick=fn;},Number,Math,String
});
assert(timer.textContent.includes('10:00'));
now += 590000; tick(); assert(timer.textContent.includes('0:10'));
now += 10000; tick(); assert(buttons.every(button=>button.disabled));
assert(!timer.textContent.includes('NaN'));
// Non-payment pages must remain usable.
vm.runInNewContext(source,{document:{getElementById:()=>null}});
console.log('PASS: server-based countdown, expiry and safe non-payment pages');
