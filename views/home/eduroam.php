<?php
$e = static function ($v) {
    return htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
};
$img = static function (string $file) use ($e): string {
    return $e(rtrim(APP_URL, '/') . '/assets/img/eduroam/' . $file);
};
?>
<style>
.edu-wrap { width: 100%; max-width: 920px; margin: 0 auto; padding: 0 0 1.5rem; box-sizing: border-box; }
.edu-hero {
    text-align: center;
    padding: clamp(1rem, 3vw, 1.5rem) 1rem;
    background: linear-gradient(160deg, #001f3f 0%, #0a3d6b 55%, #0d4f86 100%);
    color: #fff;
    border-radius: .9rem;
    margin-bottom: 1rem;
}
.edu-hero img.logo { height: 48px; width: auto; background: #fff; border-radius: .45rem; padding: .25rem .4rem; margin-bottom: .6rem; }
.edu-hero h1 { font-size: clamp(1.2rem, 4vw, 1.55rem); font-weight: 700; margin: 0 0 .35rem; }
.edu-hero p { margin: 0 auto; max-width: 36rem; font-size: .92rem; line-height: 1.45; opacity: .94; }
.edu-need, .edu-warn {
    background: #fff;
    border: 1px solid #d7e2ef;
    border-radius: .8rem;
    padding: .9rem 1rem;
    margin-bottom: 1rem;
}
.edu-need h2, .edu-panel h2 { color: #001f3f; font-size: 1.05rem; font-weight: 700; margin: 0 0 .55rem; }
.edu-need ul { margin: 0; padding-left: 1.1rem; }
.edu-need li { margin: .25rem 0; }
.edu-warn { background: #fff7ed; border-color: #fdba74; color: #9a3412; }
.edu-tabs { display: flex; gap: .5rem; margin-bottom: .85rem; }
.edu-tabs button {
    flex: 1;
    border: 1px solid #d7e2ef;
    background: #fff;
    color: #001f3f;
    border-radius: .65rem;
    padding: .65rem .5rem;
    font-weight: 700;
}
.edu-tabs button[aria-selected="true"] { background: #001f3f; color: #fff; border-color: #001f3f; }
.edu-panel { display: none; }
.edu-panel.is-on { display: block; }
.edu-step {
    display: grid;
    grid-template-columns: minmax(0, 220px) minmax(0, 1fr);
    gap: 1rem;
    align-items: center;
    background: #fff;
    border: 1px solid #d7e2ef;
    border-radius: .9rem;
    padding: .85rem;
    margin-bottom: .85rem;
}
.edu-step img { width: 100%; height: auto; display: block; border-radius: .6rem; }
.edu-step h3 { margin: 0 0 .35rem; color: #001f3f; font-size: 1rem; font-weight: 700; }
.edu-step p, .edu-step li { margin: 0 0 .35rem; color: #334155; font-size: .92rem; line-height: 1.45; }
.edu-step ol { margin: 0; padding-left: 1.15rem; }
.edu-step table { width: 100%; border-collapse: collapse; font-size: .88rem; }
.edu-step th, .edu-step td { text-align: left; padding: .35rem .4rem; border-bottom: 1px solid #e6eef6; vertical-align: top; }
.edu-step th { color: #5b6b7c; font-weight: 600; width: 42%; }
@media (max-width: 640px) {
    .edu-step { grid-template-columns: 1fr; }
    .edu-step img { max-width: 260px; margin: 0 auto; }
}
</style>

<div class="edu-wrap">
    <header class="edu-hero">
        <img class="logo" src="<?php echo $e(rtrim(APP_URL, '/') . '/assets/img/logo.png'); ?>" alt="SLGTI">
        <h1>How to connect eduroam</h1>
        <p>Use these steps on Android or iPhone. No login is required to read this page.</p>
    </header>

    <section class="edu-need">
        <h2>What you need</h2>
        <ul>
            <li><strong>Network name:</strong> eduroam</li>
            <li><strong>Username:</strong> your SIS username, with no @slgti.ac.lk</li>
            <li><strong>Password:</strong> your current SIS password. A new student’s first password is the NIC.</li>
            <li><strong>Method:</strong> EAP-TTLS, inner authentication PAP</li>
        </ul>
    </section>
    <p class="edu-warn mb-3">Do not choose PEAP or MSCHAPv2. Those options cannot check this password.</p>

    <div class="edu-tabs" role="tablist">
        <button type="button" id="eduTabAndroid" role="tab" aria-selected="true" aria-controls="eduAndroid">Android</button>
        <button type="button" id="eduTabIos" role="tab" aria-selected="false" aria-controls="eduIos">iPhone / iPad</button>
    </div>

    <section class="edu-panel is-on" id="eduAndroid" role="tabpanel" aria-labelledby="eduTabAndroid">
        <article class="edu-step">
            <img src="<?php echo $img('android-wifi.svg'); ?>" alt="Android Wi-Fi list with eduroam highlighted">
            <div>
                <h3>1. Open Wi-Fi and tap eduroam</h3>
                <ol>
                    <li>Open <strong>Settings</strong>.</li>
                    <li>Open <strong>Network &amp; internet</strong>, then <strong>Internet</strong> or <strong>Wi-Fi</strong>.</li>
                    <li>Tap <strong>eduroam</strong>.</li>
                </ol>
                <p>If an old attempt is saved, tap the gear icon, choose <strong>Forget</strong>, then tap <strong>eduroam</strong> again.</p>
            </div>
        </article>
        <article class="edu-step">
            <img src="<?php echo $img('android-settings.svg'); ?>" alt="Android eduroam form set to TTLS and PAP">
            <div>
                <h3>2. Set these options, then connect</h3>
                <table>
                    <tr><th>EAP method</th><td><strong>TTLS</strong></td></tr>
                    <tr><th>Phase 2 authentication</th><td><strong>PAP</strong></td></tr>
                    <tr><th>CA certificate</th><td><strong>Do not validate</strong></td></tr>
                    <tr><th>Domain</th><td><strong>slgti.ac.lk</strong> only if the phone asks</td></tr>
                    <tr><th>Identity</th><td>SIS username</td></tr>
                    <tr><th>Anonymous identity</th><td>Leave blank</td></tr>
                    <tr><th>Password</th><td>SIS password</td></tr>
                </table>
                <p class="mt-2 mb-0">Tap <strong>Connect</strong>.</p>
            </div>
        </article>
    </section>

    <section class="edu-panel" id="eduIos" role="tabpanel" aria-labelledby="eduTabIos" hidden>
        <article class="edu-step">
            <img src="<?php echo $img('ios-join.svg'); ?>" alt="iPhone screen asking for the eduroam username and password">
            <div>
                <h3>1. Join eduroam</h3>
                <ol>
                    <li>Open <strong>Settings</strong>, then <strong>Wi-Fi</strong>.</li>
                    <li>Tap <strong>eduroam</strong>.</li>
                    <li>Username: your SIS username.</li>
                    <li>Password: your SIS password.</li>
                    <li>Tap <strong>Join</strong>.</li>
                </ol>
            </div>
        </article>
        <article class="edu-step">
            <img src="<?php echo $img('ios-trust.svg'); ?>" alt="iPhone certificate message with the Trust button">
            <div>
                <h3>2. Trust the certificate</h3>
                <p>When the certificate message appears, tap <strong>Trust</strong>.</p>
                <p class="mb-0">If the password is rejected again, forget <strong>eduroam</strong> under Wi-Fi settings and repeat the steps. The iPhone screen cannot choose TTLS and PAP. If it still fails, ask the IT office for the eduroam profile.</p>
            </div>
        </article>
    </section>
</div>
<script>
(function () {
    var androidBtn = document.getElementById('eduTabAndroid');
    var iosBtn = document.getElementById('eduTabIos');
    var android = document.getElementById('eduAndroid');
    var ios = document.getElementById('eduIos');
    function show(which) {
        var isAndroid = which === 'android';
        android.classList.toggle('is-on', isAndroid);
        ios.classList.toggle('is-on', !isAndroid);
        android.hidden = !isAndroid;
        ios.hidden = isAndroid;
        androidBtn.setAttribute('aria-selected', isAndroid ? 'true' : 'false');
        iosBtn.setAttribute('aria-selected', isAndroid ? 'false' : 'true');
    }
    androidBtn.addEventListener('click', function () { show('android'); });
    iosBtn.addEventListener('click', function () { show('ios'); });
})();
</script>
