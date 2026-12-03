<?php
// parent_paiement_bloc.php — Bloc « Payer mes factures » du parent.
// Module de paiement identique à celui du site du restaurant (Carte bancaire · Transfert mobile Waafi / D-Money / CAC Pay · Espèces).
// Affiché dans le tableau de bord du parent et dans la page « Mes paiements ». L'enregistrement est fait par parent_payer.php.
require_once 'passerelles.php';

function mnt($m): string { return number_format((float) $m, DEVISE === 'DJF' ? 0 : 2, ',', ' ') . ' ' . (DEVISE === 'DJF' ? 'FDJ' : DEVISE); }
function mois_p(string $ym): string {
    $m = ['janvier','février','mars','avril','mai','juin','juillet','août','septembre','octobre','novembre','décembre'];
    return $m[(int) substr($ym, 5, 2) - 1] . ' ' . substr($ym, 0, 4);
}

// Factures impayées du parent (avec : un paiement est-il déjà en cours de vérification ?)
function factures_a_payer(PDO $pdo, int $idParent): array {
    $st = $pdo->prepare("SELECT f.*, CONCAT_WS(' ', e.prenom, e.nom) AS eleve,
            (SELECT COUNT(*) FROM paiements p WHERE p.facture_id = f.id AND p.statut = 'en_attente') AS en_cours
        FROM factures f JOIN eleves e ON e.id = f.eleve_id
        WHERE f.parent_id = ? AND f.statut = 'impayee' ORDER BY f.date_echeance, f.id");
    $st->execute([$idParent]);
    return $st->fetchAll();
}

// $retour = page où revenir après le paiement (parent_dash.php ou parent_paiements.php)
function bloc_a_payer(array $a_payer, string $csrf, string $retour): void {
    $total = array_sum(array_column($a_payer, 'montant')); ?>
    <style>
        .fact { background: #fff; border: 1px solid var(--bord); border-radius: 14px; padding: 14px; margin-bottom: 10px; }
        .fact-t { display: flex; justify-content: space-between; gap: 12px; align-items: flex-start; }
        .fact-t b { display: block; } .fact-t small { display: block; color: var(--texte-2); }
        .fact-m { font-size: 18px; font-weight: 700; white-space: nowrap; }
        .btn-payer { margin-top: 12px; padding: 11px 20px; border: 0; border-radius: 10px; background: var(--primaire); color: #fff; font: inherit; font-weight: 700; cursor: pointer; }
        /* ---- fenêtre de paiement ---- */
        #modalPay { position: fixed; inset: 0; background: color-mix(in srgb, var(--nuit) 55%, transparent); display: none; align-items: flex-end; justify-content: center; z-index: 50; }
        #modalPay.ouvert { display: flex; }
        #modalPay .mp { background: #faf6ef; width: 100%; max-width: 520px; max-height: 92vh; overflow-y: auto; border-radius: 20px 20px 0 0; padding: 18px; --gold: var(--primaire-clair-2); --gd: var(--primaire); --bad: #dc2626; }
        #modalPay h3 { margin: 0 0 2px; } #modalPay .mp-sous { color: #7a7060; font-size: 13px; margin-bottom: 12px; }
        #modalPay label { display: block; font-weight: 600; font-size: 13px; margin: 8px 0 4px; }
        #modalPay .inp { width: 100%; box-sizing: border-box; font: inherit; font-size: 16px; padding: 12px; border: 1px solid #cbd5e1; border-radius: 10px; background: #fff; }
        .mp-fermer { float: right; border: 0; background: none; font-size: 26px; cursor: pointer; line-height: 1; }
        .mp-ok { width: 100%; margin-top: 4px; padding: 14px; border: 0; border-radius: 12px; font: inherit; font-weight: 700; font-size: 16px; color: #fff; background: linear-gradient(90deg, var(--primaire), var(--accent)); cursor: pointer; }
        .mp-ok:disabled { opacity: .6; }
        /* CSS du module de paiement (identique au site du restaurant) */
        .pm{display:grid;grid-template-columns:repeat(3,1fr);gap:8px;margin:6px 0 12px}
        .pm button{padding:12px 6px;border-radius:12px;background:#fff;border:1.5px solid #e3d8c5;font-weight:600;font-size:13px;line-height:1.3}
        .pm button span{display:block;font-size:22px}
        .pm button.on{background:var(--gold);border-color:var(--gd)}
        .pbox{background:#fff;border:1px solid #e3d8c5;border-radius:16px;padding:14px;margin-bottom:12px}
        .pbox .row2{display:grid;grid-template-columns:1fr 1fr;gap:10px}
        .wal{display:grid;grid-template-columns:repeat(3,1fr);gap:8px;margin-bottom:10px}
        .wal button{padding:12px 4px;border-radius:12px;border:1.5px solid #e3d8c5;background:#faf6ef;font-weight:700;font-size:13px}
        .wal button.on{border-color:var(--gd);background:var(--primaire-clair-2)}
        .hint{font-size:12px;color:#7a7060;margin-top:4px}
        .err{color:var(--bad);font-size:12px;min-height:16px}
        .lock{font-size:12px;color:#5c7a5c;display:flex;gap:6px;align-items:center;margin-top:6px}
    </style>

    <h2>Payer mes factures<?= $a_payer ? ' · ' . h(mnt($total)) : '' ?></h2>
    <?php if (!$a_payer): ?><p class="vide">Aucune facture à payer. Merci ! 🎉</p><?php endif; ?>
    <?php foreach ($a_payer as $f): $retard = $f['date_echeance'] < date('Y-m-d'); ?>
        <div class="fact">
            <div class="fact-t">
                <div><b><?= h($f['eleve']) ?></b><small>Transport · <?= h(mois_p($f['periode'])) ?></small>
                    <small style="<?= $retard ? 'color:var(--rouge);font-weight:700' : '' ?>"><?= $retard ? 'En retard · ' : 'À payer avant le ' ?><?= h(date('d/m/Y', strtotime($f['date_echeance']))) ?></small></div>
                <div class="fact-m"><?= h(mnt($f['montant'])) ?></div>
            </div>
            <?php if ((int) $f['en_cours'] > 0): ?>
                <p class="note" style="margin-top:12px">⏳ Ton paiement est en cours de vérification par le service financier.</p>
            <?php else: ?>
                <button type="button" class="btn-payer" onclick="ouvrirPay(<?= (int) $f['id'] ?>, <?= h(json_encode($f['eleve'] . ' · ' . mois_p($f['periode']) . ' · ' . mnt($f['montant']), JSON_UNESCAPED_UNICODE)) ?>)">Payer</button>
            <?php endif; ?>
        </div>
    <?php endforeach; ?>

    <!-- Fenêtre de paiement -->
    <div id="modalPay" onclick="if(event.target===this)fermerPay()">
        <form class="mp" id="formPay" method="post" action="parent_payer.php" novalidate>
            <button type="button" class="mp-fermer" onclick="fermerPay()" aria-label="Fermer">×</button>
            <h3>Paiement</h3><div class="mp-sous" id="mpTitre"></div>
            <input type="hidden" name="csrf" value="<?= h($csrf) ?>"><input type="hidden" name="retour" value="<?= h($retour) ?>">
            <input type="hidden" name="facture_id" id="fId"><input type="hidden" name="m" id="fM"><input type="hidden" name="w" id="fW">
            <input type="hidden" name="num" id="fNum"><input type="hidden" name="ref" id="fRef"><input type="hidden" name="last4" id="fLast4">
            <div id="mpBloc"></div>
            <button type="submit" class="mp-ok">Valider le paiement</button>
        </form>
    </div>

    <script>
    /* ---------- MODULE PAIEMENT (identique au site du restaurant) ---------- */
    const PT={
      pay:["Mode de paiement","Payment method","طريقة الدفع"],
      card:["Carte bancaire","Bank card","بطاقة بنكية"],
      mob:["Transfert mobile","Mobile transfer","تحويل عبر الهاتف"],
      cash:["Espèces au bureau","Cash at the office","نقدًا في المكتب"],
      cnum:["Numéro de carte","Card number","رقم البطاقة"],
      cname:["Nom sur la carte","Name on card","الاسم على البطاقة"],
      cexp:["Expiration (MM/AA)","Expiry (MM/YY)","تاريخ الانتهاء (شهر/سنة)"],
      ccvv:["Code CVV","CVV code","رمز CVV"],
      cvvh:["Les 3 chiffres au dos de la carte","3 digits on the back of the card","الأرقام الثلاثة على ظهر البطاقة"],
      safe:["Paiement sécurisé — votre code n'est jamais enregistré","Secure payment — your code is never stored","دفع آمن — لا يتم حفظ رمزك أبدًا"],
      how:["Avec quel service payez-vous ?","Which service will you use?","بأي خدمة ستدفع؟"],
      wnum:["Votre numéro","Your number","رقمك"],
      wref:["Référence de la transaction","Transaction reference","مرجع العملية"],
      wsend:["Envoyez le montant au","Send the amount to","أرسل المبلغ إلى"],
      e1:["Choisissez un mode de paiement","Choose a payment method","اختر طريقة الدفع"],
      e2:["Numéro de carte invalide","Invalid card number","رقم البطاقة غير صحيح"],
      e3:["Date d'expiration invalide ou dépassée","Invalid or expired date","تاريخ غير صالح أو منتهي"],
      e4:["Le CVV doit contenir 3 chiffres","CVV must be 3 digits","يجب أن يتكون CVV من 3 أرقام"],
      e5:["Indiquez le nom sur la carte","Enter the name on the card","أدخل الاسم على البطاقة"],
      e6:["Choisissez Waafi, D-Money ou CAC Pay","Choose Waafi, D-Money or CAC Pay","اختر Waafi أو D-Money أو CAC Pay"],
      e7:["Numéro invalide (8 chiffres, ex : 77 12 34 56)","Invalid number (8 digits, e.g. 77 12 34 56)","رقم غير صحيح (8 أرقام)"],
      e8:["Entrez la référence reçue par SMS","Enter the reference received by SMS","أدخل المرجع المستلم عبر الرسائل"]
    };
    const pt=k=>PT[k][+(document.getElementById('lang')?.value||0)];

    /* Numéros de l'établissement qui reçoivent les transferts (réglés dans config_paiement.php) */
    const WALLETS={
      waafi:{n:"Waafi",to:<?= json_encode(NUM_WAAFI) ?>},
      dmoney:{n:"D-Money",to:<?= json_encode(NUM_DMONEY) ?>},
      cacpay:{n:"CAC Pay",to:<?= json_encode(NUM_CACPAY) ?>}
    };
    let PAY={m:"",w:""};

    function payBlock(){
      return `<label>${pt('pay')}</label>
      <div class="pm">
        <button type="button" data-m="card" onclick="setPay('card')"><span>💳</span>${pt('card')}</button>
        <button type="button" data-m="mob" onclick="setPay('mob')"><span>📱</span>${pt('mob')}</button>
        <button type="button" data-m="cash" onclick="setPay('cash')"><span>💵</span>${pt('cash')}</button>
      </div>
      <div id="pzone"></div><div class="err" id="perr"></div>`;
    }

    function setPay(m){
      PAY={m,w:""};
      document.querySelectorAll('.pm button').forEach(b=>b.classList.toggle('on',b.dataset.m===m));
      document.getElementById('perr').textContent="";
      const z=document.getElementById('pzone');
      if(m==='card'){
        z.innerHTML=`<div class="pbox">
          <label>${pt('cnum')}</label>
          <input class="inp" id="cnum" inputmode="numeric" autocomplete="cc-number" placeholder="1234 5678 9012 3456" maxlength="19" oninput="fmtCard(this)">
          <label>${pt('cname')}</label>
          <input class="inp" id="cname" autocomplete="cc-name" placeholder="AHMED ALI">
          <div class="row2">
            <div><label>${pt('cexp')}</label><input class="inp" id="cexp" inputmode="numeric" autocomplete="cc-exp" placeholder="08/28" maxlength="5" oninput="fmtExp(this)"></div>
            <div><label>${pt('ccvv')}</label><input class="inp" id="ccvv" type="password" inputmode="numeric" autocomplete="cc-csc" placeholder="•••" maxlength="3" oninput="this.value=this.value.replace(/\\D/g,'')"></div>
          </div>
          <div class="hint">${pt('cvvh')}</div>
          <div class="lock">🔒 ${pt('safe')}</div>
        </div>`;
      }else if(m==='mob'){
        z.innerHTML=`<div class="pbox">
          <label>${pt('how')}</label>
          <div class="wal">${Object.entries(WALLETS).map(([k,w])=>`<button type="button" data-w="${k}" onclick="setWal('${k}')">${w.n}</button>`).join('')}</div>
          <div id="wzone"></div>
        </div>`;
      }else z.innerHTML="";
    }

    function setWal(k){
      PAY.w=k;
      document.querySelectorAll('.wal button').forEach(b=>b.classList.toggle('on',b.dataset.w===k));
      document.getElementById('wzone').innerHTML=`
        <div class="hint" style="margin-bottom:8px">${pt('wsend')} <b>${WALLETS[k].to}</b> (${WALLETS[k].n})</div>
        <label>${pt('wnum')} ${WALLETS[k].n}</label>
        <input class="inp" id="wnum" inputmode="tel" placeholder="77 12 34 56" maxlength="11">
        <label>${pt('wref')}</label>
        <input class="inp" id="wref" placeholder="Ex : TX84F2K9">`;
    }

    function fmtCard(i){i.value=i.value.replace(/\D/g,'').slice(0,16).replace(/(\d{4})(?=\d)/g,'$1 ')}
    function fmtExp(i){let v=i.value.replace(/\D/g,'').slice(0,4);i.value=v.length>2?v.slice(0,2)+'/'+v.slice(2):v}

    /* Algorithme de Luhn : vérifie qu'un numéro de carte est plausible */
    function luhn(n){let s=0,d=false;for(let i=n.length-1;i>=0;i--){let x=+n[i];if(d){x*=2;if(x>9)x-=9}s+=x;d=!d}return s%10===0}

    /* Retourne un objet paiement SANS données sensibles, ou null si erreur */
    function checkPay(){
      const e=document.getElementById('perr'),bad=k=>{e.textContent=pt(k);return null};
      if(!PAY.m)return bad('e1');
      if(PAY.m==='card'){
        const n=document.getElementById('cnum').value.replace(/\s/g,''),
              nm=document.getElementById('cname').value.trim(),
              ex=document.getElementById('cexp').value,
              cv=document.getElementById('ccvv').value;
        if(n.length<13||!luhn(n))return bad('e2');
        if(!nm)return bad('e5');
        const [mm,aa]=ex.split('/').map(Number),now=new Date();
        if(!mm||mm>12||!aa||new Date(2000+aa,mm)<=now)return bad('e3');
        if(!/^\d{3}$/.test(cv))return bad('e4');
        e.textContent="";
        // On garde seulement les 4 derniers chiffres — jamais le numéro complet ni le CVV
        return {m:'card',last4:n.slice(-4),label:pt('card')+' •••• '+n.slice(-4)};
      }
      if(PAY.m==='mob'){
        if(!PAY.w)return bad('e6');
        const num=document.getElementById('wnum').value.replace(/\D/g,''),
              ref=document.getElementById('wref').value.trim();
        if(!/^77\d{6}$/.test(num))return bad('e7');
        if(ref.length<4)return bad('e8');
        e.textContent="";
        return {m:'mob',w:PAY.w,num,ref,label:WALLETS[PAY.w].n+' · '+num};
      }
      e.textContent="";
      return {m:'cash',label:pt('cash')};
    }

    /* ---------- Fenêtre de paiement ---------- */
    function ouvrirPay(idFacture, titre){
      document.getElementById('fId').value=idFacture;
      document.getElementById('mpTitre').textContent=titre;
      document.getElementById('mpBloc').innerHTML=payBlock();
      PAY={m:"",w:""};
      document.getElementById('modalPay').classList.add('ouvert');
    }
    function fermerPay(){ document.getElementById('modalPay').classList.remove('ouvert'); document.getElementById('mpBloc').innerHTML=''; }
    document.getElementById('formPay').addEventListener('submit', ev=>{
      const pay=checkPay(); if(!pay){ ev.preventDefault(); return; }
      // Seules les infos NON sensibles partent au serveur (jamais le numéro complet de carte ni le CVV)
      document.getElementById('fM').value=pay.m; document.getElementById('fW').value=pay.w||'';
      document.getElementById('fNum').value=pay.num||''; document.getElementById('fRef').value=pay.ref||''; document.getElementById('fLast4').value=pay.last4||'';
      const b=ev.target.querySelector('.mp-ok'); b.disabled=true; b.textContent='…';
    });
    </script>
<?php }
