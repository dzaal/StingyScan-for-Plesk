const fs=require('node:fs'),vm=require('node:vm'),assert=require('node:assert/strict');
const source=fs.readFileSync('plib/views/scripts/index/index.php','utf8'),setup={style:{display:'none'}},warning={style:{display:'none'}},warningText={textContent:''},ctx={vtI18n:{text:s=>s},document:{getElementById:id=>({'vt-api-setup':setup,'vt-api-warning':warning,'vt-api-warning-text':warningText}[id]||null)}};vm.createContext(ctx);
for(const name of ['vtSettingsValid','vtApiSetupNeeded','vtUpdateApiSetup'])vm.runInContext(source.match(new RegExp('function '+name+'\\([^\\n]+'))[0],ctx);
assert.equal(ctx.vtApiSetupNeeded({has_key:false,abusech_key_set:false},true),true);
assert.equal(ctx.vtApiSetupNeeded({has_key:true,abusech_key_set:false},true),true,'Missing feed key must prompt even with VT configured');
assert.equal(ctx.vtApiSetupNeeded({has_key:true,abusech_key_set:true},true),false);
assert.equal(ctx.vtApiSetupNeeded({has_key:true,api_key_invalid:true,abusech_key_set:true},true),false,'A rejected saved key is a validation error, not missing configuration');
assert.equal(ctx.vtApiSetupNeeded({has_key:true},false),false,'Customers must not be asked to configure administrator feed credentials');
assert.equal(ctx.vtApiSetupNeeded({has_key:false},false),true);
assert.equal(ctx.vtApiSetupNeeded({error:'Unavailable'},true),false,'Unknown settings must not imply missing credentials');
const banner=source.slice(source.indexOf('<section class="vt-card" id="vt-api-setup"'),source.indexOf('<!-- Scan Monitor:'));
assert(banner.includes('https://www.virustotal.com/gui/my-apikey')&&banner.includes('https://auth.abuse.ch/'));
assert(source.indexOf('id="vt-api-setup"')<source.indexOf('id="vtpanel-dashboard"'),'Guidance must be outside tab panels');
assert(!banner.includes('type="password"'),'Setup guidance must not expose or duplicate credential fields');
console.log('Startup API guidance: both keys, invalid VT, shared-key/customer scope, unknown settings and all-tab placement passed');

ctx.vtUpdateApiSetup({has_key:false,abusech_key_set:false},true);assert.equal(setup.style.display,'block');
ctx.vtUpdateApiSetup({has_key:true,abusech_key_set:true,api_key_invalid:true},true);assert.equal(setup.style.display,'none','Both saved keys hide first-time guidance regardless of auth-test result');
ctx.vtUpdateApiSetup({has_key:true,abusech_key_set:false},true);assert.equal(setup.style.display,'block');
ctx.vtUpdateApiSetup({error:'Settings timeout'},true);assert.equal(setup.style.display,'none','An unavailable response must clear stale missing-key guidance');
const load=source.slice(source.indexOf('function loadSettingsForm(cfg){'),source.indexOf('function loadSettingsForm(cfg){')+200);assert(load.indexOf('vtUpdateApiSetup')<load.indexOf('vtSettingsLoadState'),'Banner state must update even when the form refuses unavailable settings');
console.log('Saved-key validation is separate from onboarding, and failed reloads clear stale prompts');

ctx.vtUpdateApiSetup({has_key:true,abusech_key_set:true,api_key_invalid:true},true);assert.equal(setup.style.display,'none');assert.equal(warning.style.display,'flex');assert.equal(warningText.textContent,'API key not accepted · VirusTotal');
ctx.vtUpdateApiSetup({has_key:true,abusech_key_set:true,api_key_invalid:false},true);assert.equal(warning.style.display,'none');assert.equal(setup.style.display,'none');
ctx.vtUpdateApiSetup({error:'Settings timeout'},true);assert.equal(warning.style.display,'none');assert.equal(setup.style.display,'none');
console.log('Rejected saved keys retain a specific validation warning, while fully configured valid keys show neither prompt');
