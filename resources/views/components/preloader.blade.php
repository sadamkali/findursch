<style id="fus-preloader-css">
html.fus-lock{overflow:hidden!important}
#fus-preloader{--g:#0c5a49;--gold:#ffb32b;--w:clamp(150px,min(54vw,320px),340px);position:fixed;inset:0;z-index:2147483000;display:grid;place-items:center;overflow:hidden;background:#fff;font-family:Inter,system-ui,sans-serif;-webkit-font-smoothing:antialiased}
#fus-preloader *{box-sizing:border-box}
.fus-panel{position:absolute;left:0;right:0;height:50.3%;background:#fff;transition:transform .95s cubic-bezier(.76,0,.2,1) .3s;will-change:transform}
.fus-top{top:0}.fus-bot{bottom:0}.fus-top:after,.fus-bot:before{content:"";position:absolute;left:0;right:0;height:3px;background:linear-gradient(90deg,transparent,var(--gold),transparent);opacity:0;transition:opacity .25s .3s}.fus-top:after{bottom:0}.fus-bot:before{top:0}
#fus-preloader.fus-done{pointer-events:none}.fus-done .fus-top{transform:translateY(-101%)}.fus-done .fus-bot{transform:translateY(101%)}.fus-done .fus-panel:after,.fus-done .fus-panel:before{opacity:1}
.fus-content{position:relative;z-index:2;display:flex;flex-direction:column;align-items:center;padding-top:55px;transition:opacity .45s,transform .45s}.fus-done .fus-content{opacity:0;transform:scale(1.08)}
.fus-stage{position:relative;width:var(--w);aspect-ratio:640/519;margin-bottom:32px}.fus-halo{position:absolute;left:50%;top:50%;width:155%;aspect-ratio:1;transform:translate(-50%,-50%);border-radius:50%;background:radial-gradient(closest-side,rgba(255,179,43,.24),rgba(12,90,73,.09) 58%,transparent 74%);animation:fusHalo 3.2s ease-in-out infinite}
.fus-ring{position:absolute;left:50%;top:50%;width:132%;aspect-ratio:1;transform:translate(-50%,-50%);border-radius:50%;border:1.5px dashed rgba(12,90,73,.26);animation:fusSpin 14s linear infinite}.fus-ring i{position:absolute;left:50%;border-radius:50%}.fus-ring i:first-child{top:-6px;width:12px;height:12px;margin-left:-6px;background:var(--gold);box-shadow:0 0 16px 4px rgba(255,179,43,.5)}.fus-ring i:last-child{bottom:-5px;width:9px;height:9px;margin-left:-4px;background:var(--g)}
.fus-logo{position:absolute;inset:0;animation:fusFloat 3.4s ease-in-out 2s infinite}.fus-logo img{position:absolute;inset:0;width:100%;height:100%;object-fit:contain;opacity:0;user-select:none;pointer-events:none;will-change:transform,opacity}.fus-logo .l-bookl{transform-origin:51% 92%}.fus-logo .l-bookr{transform-origin:52.5% 92%}.fus-logo .l-tassel{transform-origin:81% 26.5%}.fus-logo .l-flag{transform-origin:53% 38%}
.fus-go .l-base{animation:fuBase 1.2s cubic-bezier(.22,.9,.25,1) .1s both}.fus-go .l-bookl{animation:fuBookL .85s cubic-bezier(.34,1.56,.64,1) .8s both}.fus-go .l-bookr{animation:fuBookR .85s cubic-bezier(.34,1.56,.64,1) .9s both}.fus-go .l-tassel{animation:fuTassel .9s cubic-bezier(.34,1.56,.64,1) 1.1s both,fuSwing 2.8s ease-in-out 2s infinite}.fus-go .l-flag{animation:fuFlag .6s cubic-bezier(.34,1.56,.64,1) 1.3s both,fuWave 1.4s ease-in-out 2s infinite}
.fus-spark{position:absolute;inset:0;pointer-events:none}.fus-spark s{position:absolute;bottom:8%;left:var(--x);width:var(--s);height:var(--s);border-radius:50%;background:var(--c);opacity:0}.fus-go .fus-spark s{animation:fuRise var(--d) ease-out var(--t) infinite}
.fus-info{display:flex;flex-direction:column;align-items:center;text-align:center}.fus-brand{display:flex;font-weight:800;font-size:calc(var(--w)*.125);letter-spacing:.02em;line-height:1;color:var(--g)}.fus-brand span{display:inline-block;opacity:0}.fus-brand .u{color:var(--gold)}.fus-go .fus-brand span{animation:fuLetter .55s cubic-bezier(.2,.9,.3,1.3) calc(1.3s + var(--i)*.06s) both}
.fus-msg{margin-top:10px;min-height:1.4em;font-size:clamp(11px,calc(var(--w)*.048),14.5px);font-weight:500;letter-spacing:.04em;color:rgba(12,90,73,.72);text-align:center}.fus-bar{position:relative;width:calc(var(--w)*.9);height:6px;margin-top:calc(var(--w)*.06 + 4px);border-radius:99px;background:rgba(12,90,73,.12);overflow:hidden}.fus-bar span{position:absolute;inset:0;border-radius:inherit;transform-origin:left;transform:scaleX(0);background:linear-gradient(90deg,var(--g),#2a7263 55%,var(--gold));transition:transform .25s}.fus-pct{margin-top:9px;font-size:12px;font-weight:700;letter-spacing:.08em;color:var(--g);font-variant-numeric:tabular-nums}
@keyframes fuBase{0%{opacity:0;clip-path:inset(100% 0 0);transform:translateY(18px) scale(.92)}55%{opacity:1}100%{opacity:1;clip-path:inset(0);transform:none}}@keyframes fuBookL{0%{opacity:0;transform:rotate(20deg) scale(.55)}100%{opacity:1;transform:none}}@keyframes fuBookR{0%{opacity:0;transform:rotate(-20deg) scale(.55)}100%{opacity:1;transform:none}}@keyframes fuTassel{0%{opacity:0;transform:rotate(-75deg)}100%{opacity:1;transform:rotate(0)}}@keyframes fuSwing{0%,100%{transform:rotate(0)}25%{transform:rotate(-5deg)}75%{transform:rotate(5deg)}}@keyframes fuFlag{0%{opacity:0;transform:scaleX(0)}100%{opacity:1;transform:scaleX(1)}}@keyframes fuWave{0%,100%{transform:skewY(0) scaleX(1)}25%{transform:skewY(-5deg) scaleX(.93)}75%{transform:skewY(5deg) scaleX(1.05)}}@keyframes fusHalo{0%,100%{transform:translate(-50%,-50%) scale(.92)}50%{transform:translate(-50%,-50%) scale(1.08)}}@keyframes fusSpin{to{transform:translate(-50%,-50%) rotate(360deg)}}@keyframes fusFloat{0%,100%{transform:translateY(0)}50%{transform:translateY(-6px)}}@keyframes fuRise{0%{opacity:0;transform:translateY(0) scale(.6)}15%{opacity:.9}100%{opacity:0;transform:translateY(-120px) scale(1.1)}}@keyframes fuLetter{0%{opacity:0;transform:translateY(14px) scale(.8)}100%{opacity:1;transform:none}}
@media(orientation:landscape) and (max-height:520px){#fus-preloader{--w:clamp(110px,min(34vw,260px))}.fus-content{flex-direction:row;padding-top:0;gap:calc(var(--w)*.35)}.fus-stage{margin-bottom:0}.fus-info{align-items:flex-start;text-align:left}.fus-brand{font-size:calc(var(--w)*.15)}.fus-bar{width:calc(var(--w)*1.05)}}
@media(prefers-reduced-motion:reduce){.fus-ring,.fus-halo,.fus-logo,.fus-spark{animation:none!important}.fus-go .fus-logo img,.fus-go .fus-brand span{animation:fuFade .35s both!important}.fus-spark{display:none}@keyframes fuFade{from{opacity:0}to{opacity:1}}}
</style>
<noscript><style>#fus-preloader{display:none!important}</style></noscript>
<div id="fus-preloader" role="status" aria-live="polite" aria-label="Loading FindUrSch">
 <div class="fus-panel fus-top"></div><div class="fus-panel fus-bot"></div>
 <div class="fus-content"><div class="fus-stage">
  <span class="fus-halo"></span><span class="fus-ring"><i></i><i></i></span>
  <div class="fus-spark" aria-hidden="true"><s style="--x:14%;--s:6px;--c:#ffb32b;--d:3.6s;--t:1.8s"></s><s style="--x:28%;--s:4px;--c:#0c5a49;--d:4.2s;--t:2.6s"></s><s style="--x:58%;--s:7px;--c:#ffb32b;--d:4.4s;--t:2.1s"></s><s style="--x:86%;--s:6px;--c:#ffb32b;--d:4.1s;--t:2.9s"></s></div>
  <div class="fus-logo" aria-hidden="true">
   <img class="l-base" src="{{ asset('brand/findursch-emblem.png') }}" alt="" decoding="async">
   <img class="l-bookl" src="{{ asset('images/preloader/bookl.webp') }}" alt="" decoding="async">
   <img class="l-bookr" src="{{ asset('images/preloader/bookr.webp') }}" alt="" decoding="async">
   <img class="l-tassel" src="{{ asset('images/preloader/tassel.webp') }}" alt="" decoding="async">
   <img class="l-flag" src="{{ asset('images/preloader/flag.webp') }}" alt="" decoding="async">
  </div>
 </div><div class="fus-info">
  <div class="fus-brand" aria-hidden="true"><span style="--i:0">F</span><span style="--i:1">i</span><span style="--i:2">n</span><span style="--i:3">d</span><span class="u" style="--i:4">U</span><span class="u" style="--i:5">R</span><span style="--i:6">S</span><span style="--i:7">C</span><span style="--i:8">H</span></div>
  <div class="fus-msg" id="fus-message">Finding schools across Uganda…</div>
  <div class="fus-bar" role="progressbar" aria-label="Page loading" aria-valuemin="0" aria-valuemax="100" aria-valuenow="0"><span id="fus-progress"></span></div>
  <div class="fus-pct" id="fus-percent">0%</div>
 </div></div>
</div>
<script>
(function(){
 const root=document.getElementById('fus-preloader');if(!root)return;
 const bar=document.getElementById('fus-progress'),pct=document.getElementById('fus-percent'),msg=document.getElementById('fus-message');
 const track=bar&&bar.parentElement;const start=Date.now(),minimum=1250,maximum=8000;let value=0,done=false,frame=0;
 const messages=['Finding schools across Uganda…','Loading districts & regions…','Getting things ready…'];
 const rootHtml=document.documentElement;rootHtml.classList.add('fus-lock');
 const images=Array.from(root.querySelectorAll('img')).map(img=>new Promise(resolve=>{if(img.complete&&img.naturalWidth)return resolve();img.addEventListener('load',resolve,{once:true});img.addEventListener('error',resolve,{once:true});setTimeout(resolve,2500)}));
 function update(v){value=Math.min(100,Math.max(value,v));if(bar)bar.style.transform='scaleX('+(value/100)+')';if(pct)pct.textContent=Math.round(value)+'%';if(track)track.setAttribute('aria-valuenow',String(Math.round(value)))}
 function tick(){if(done)return;const elapsed=Date.now()-start;update(Math.min(94,5+elapsed/maximum*80));if(msg&&elapsed>1500)msg.textContent=messages[Math.min(2,Math.floor(elapsed/2200))];frame=requestAnimationFrame(tick)}
 function finish(){if(done)return;done=true;cancelAnimationFrame(frame);update(100);if(msg)msg.textContent='Welcome to FindUrSch';setTimeout(()=>{root.classList.add('fus-done');rootHtml.classList.remove('fus-lock');setTimeout(()=>root.remove(),1150)},Math.max(0,minimum-(Date.now()-start)))}
 root.classList.add('fus-go');frame=requestAnimationFrame(tick);
 Promise.allSettled(images).then(()=>{if(document.readyState==='complete')finish();else window.addEventListener('load',finish,{once:true})});
 if(document.readyState==='complete')setTimeout(finish,minimum);else window.addEventListener('load',finish,{once:true});
 setTimeout(finish,maximum);
})();
</script>