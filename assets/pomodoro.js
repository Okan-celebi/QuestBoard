// ============================================================
// assets/pomodoro.js — Sıkı Pomodoro Kilidi & Web Audio Sesleri
// ============================================================
(function() {
    'use strict';

    var kart = document.getElementById('pomoKart');
    if (!kart) return;

    var sayacEl       = document.getElementById('pomoSayac');
    var altDurumEl    = document.getElementById('pomoAltDurum');
    var halkaBarEl    = document.getElementById('pomoHalkaBar');
    var etiketInput   = document.getElementById('pomoEtiketInput');
    var gorevSelect   = document.getElementById('pomoGorevSelect');
    var gorevOzelSarmal = document.getElementById('pomoGorevOzelSelect');
    var gorevTetik    = document.getElementById('pomoGorevTetik');
    var gorevListe    = document.getElementById('pomoGorevListe');
    var gorevBitisKutu = document.getElementById('pomoGorevBitisKutu');
    var bitisGorevAdi = document.getElementById('pomoBitisGorevAdi');
    var gorevTamamlaBtn = document.getElementById('pomoGorevTamamlaBtn');
    var gorevDevamBtn = document.getElementById('pomoGorevDevamBtn');
    var kapanisForm   = document.getElementById('pomoKapanisNotuForm');
    var kapanisBaslik = document.getElementById('pomoKapanisBaslik');
    var kapanisInput  = document.getElementById('pomoKapanisInput');
    var baslatAlan    = document.getElementById('pomoBaslatAlan');
    var aktifAlan     = document.getElementById('pomoAktifAlan');
    var baslatBtn     = document.getElementById('pomoBaslatBtn');
    var iptalBtn      = document.getElementById('pomoIptalBtn');
    var tamEkranBtn   = document.getElementById('pomoTamEkranBtn');
    var iptalKutusu   = document.getElementById('pomoIptalKutusu');
    var iptalMetin    = document.getElementById('pomoIptalMetin');
    var aktifKonuEl   = document.getElementById('pomoAktifKonu');
    var limitBilgi    = document.getElementById('pomoLimitBilgi');
    var sureButonlari = document.querySelectorAll('[data-sure-sec]');

    var sesSlider        = document.getElementById('pomoSesSlider');
    var sesDegerEl       = document.getElementById('pomoSesDeger');
    var tumunuSusturBtn  = document.getElementById('pomoTumunuSusturBtn');
    var sonMiksBtn       = document.getElementById('pomoSonMiksBtn');
    var aktifKanalSayac  = document.getElementById('pomoAktifKanalSayac');
    var kanalKartlari    = document.querySelectorAll('[data-ses-kanal]');

    var varsayilanSure = Number(kart.getAttribute('data-varsayilan-sure') || 1200);
    var halkaCevre     = Number(kart.getAttribute('data-halka-cevre') || 640.88);

    var seciliSure     = varsayilanSure;
    var aktifMi        = false;
    var tamamlaniyor   = false;
    var bitisMs        = 0;
    var sayacTimer     = null;
    var wakeLock       = null;
    var sonTamamlananGorevId = '';

    // ---- 0) ÖZEL GÖREV SEÇİCİ SENKRONİZASYONU ----
    function optionBulByDeger(selectEl, deger) {
        if (!selectEl || !selectEl.options) return null;
        var aranan = String(deger);
        for (var i = 0; i < selectEl.options.length; i++) {
            if (selectEl.options[i].value === aranan) {
                return selectEl.options[i];
            }
        }
        return null;
    }

    function ozelSelectKapat() {
        if (!gorevOzelSarmal || !gorevTetik) return;
        gorevOzelSarmal.classList.remove('acik');
        gorevTetik.setAttribute('aria-expanded', 'false');
    }

    function ozelSelectAc() {
        if (!gorevOzelSarmal || !gorevTetik) return;
        if (aktifMi || (gorevSelect && gorevSelect.disabled)) return;
        gorevOzelSarmal.classList.add('acik');
        gorevTetik.setAttribute('aria-expanded', 'true');
    }

    function ozelSelectDurumuGuncelle() {
        if (!gorevTetik || !gorevSelect) return;
        gorevTetik.disabled = Boolean(gorevSelect.disabled);
        if (gorevTetik.disabled) {
            ozelSelectKapat();
        }
    }

    function ozelSelectSenkronla() {
        if (!gorevSelect || !gorevTetik || !gorevListe) return;

        var seciliDeger = gorevSelect.value;
        var seciliMetin = '';

        while (gorevListe.firstChild) {
            gorevListe.removeChild(gorevListe.firstChild);
        }

        Array.prototype.forEach.call(gorevSelect.options, function(opt) {
            var optDeger = opt.value;
            var optMetin = (opt.textContent || '').trim();
            var seciliMi = (optDeger === seciliDeger);

            if (seciliMi && seciliMetin === '') {
                seciliMetin = optMetin;
            }

            var btn = document.createElement('button');
            btn.type = 'button';
            btn.className = 'qb-select-secenek' + (seciliMi ? ' secili' : '');
            btn.setAttribute('role', 'option');
            btn.setAttribute('aria-selected', seciliMi ? 'true' : 'false');
            btn.setAttribute('data-deger', optDeger);

            var metinSpan = document.createElement('span');
            metinSpan.className = 'qb-select-secenek-metin';
            metinSpan.textContent = optMetin;

            var tikSpan = document.createElement('span');
            tikSpan.className = 'qb-select-tik';
            tikSpan.setAttribute('aria-hidden', 'true');
            tikSpan.textContent = '✓';

            btn.appendChild(metinSpan);
            btn.appendChild(tikSpan);
            gorevListe.appendChild(btn);
        });

        if (seciliMetin === '' && gorevSelect.options.length > 0) {
            seciliMetin = (gorevSelect.options[0].textContent || '').trim();
        }

        var degerEl = gorevTetik.querySelector('.qb-select-deger');
        if (degerEl) {
            degerEl.textContent = seciliMetin;
        }
    }

    if (gorevOzelSarmal && gorevTetik && gorevListe && gorevSelect) {
        gorevTetik.addEventListener('click', function(e) {
            e.stopPropagation();
            if (gorevOzelSarmal.classList.contains('acik')) {
                ozelSelectKapat();
            } else {
                ozelSelectAc();
            }
        });

        gorevTetik.addEventListener('keydown', function(e) {
            if (e.key === 'ArrowDown' || e.key === 'Enter' || e.key === ' ') {
                if (!gorevOzelSarmal.classList.contains('acik')) {
                    e.preventDefault();
                    ozelSelectAc();
                    var aktifSecenek = gorevListe.querySelector('.qb-select-secenek.secili') || gorevListe.querySelector('.qb-select-secenek');
                    if (aktifSecenek && typeof aktifSecenek.focus === 'function') {
                        aktifSecenek.focus();
                    }
                }
            }
        });

        gorevListe.addEventListener('click', function(e) {
            var hedef = e.target && e.target.nodeType === 1 ? e.target : (e.target ? e.target.parentElement : null);
            var btn = (hedef && typeof hedef.closest === 'function') ? hedef.closest('.qb-select-secenek') : null;
            if (!btn) return;
            e.stopPropagation();
            if (aktifMi || gorevSelect.disabled) return;

            var yeniDeger = btn.getAttribute('data-deger') || '';
            if (gorevSelect.value !== yeniDeger) {
                gorevSelect.value = yeniDeger;
                gorevSelect.dispatchEvent(new Event('change', { bubbles: true }));
            } else {
                ozelSelectSenkronla();
            }
            ozelSelectKapat();
        });

        gorevSelect.addEventListener('change', ozelSelectSenkronla);

        document.addEventListener('click', function(e) {
            if (e.target && gorevOzelSarmal && !gorevOzelSarmal.contains(e.target)) {
                ozelSelectKapat();
            }
        });

        document.addEventListener('keydown', function(e) {
            if (e.key === 'Escape') {
                ozelSelectKapat();
            }
        });

        ozelSelectSenkronla();
        ozelSelectDurumuGuncelle();
    }

    // ---- 1) ZAMAN BİÇİMLENDİRME VE HALKA GÜNCELLEME ----
    function sureFormatla(saniye) {
        var guvenli = Math.max(0, Math.floor(Number(saniye) || 0));
        var dk = Math.floor(guvenli / 60);
        var sn = guvenli % 60;
        return (dk < 10 ? '0' : '') + dk + ':' + (sn < 10 ? '0' : '') + sn;
    }

    function halkaGuncelle(kalanSaniye, toplamSaniye) {
        if (!halkaBarEl) return;
        var oran = toplamSaniye > 0 ? Math.max(0, Math.min(1, kalanSaniye / toplamSaniye)) : 0;
        var offset = halkaCevre * (1 - oran);
        halkaBarEl.setAttribute('stroke-dashoffset', offset.toFixed(2));
    }

    function arayuzuSifirla(durumMetni) {
        aktifMi = false;
        tamamlaniyor = false;
        if (sayacTimer) {
            clearInterval(sayacTimer);
            sayacTimer = null;
        }
        kart.classList.remove('pomo-aktif');
        if (aktifKonuEl) {
            aktifKonuEl.hidden = true;
            aktifKonuEl.textContent = '';
        }
        if (baslatAlan) baslatAlan.hidden = false;
        if (aktifAlan) aktifAlan.hidden = true;
        if (etiketInput) etiketInput.disabled = false;
        if (gorevSelect) gorevSelect.disabled = false;
        ozelSelectDurumuGuncelle();
        sureButonlari.forEach(function(btn) {
            btn.disabled = false;
        });
        if (sayacEl) sayacEl.textContent = sureFormatla(seciliSure);
        if (altDurumEl) altDurumEl.textContent = durumMetni || 'Odaklanmaya Hazır';
        halkaGuncelle(seciliSure, seciliSure);
        ekranKilidiBirak();
    }

    // ---- 2) WAKE LOCK & TAM EKRAN YÖNETİMİ ----
    function ekranKilidiAc() {
        if (!('wakeLock' in navigator) || !navigator.wakeLock || typeof navigator.wakeLock.request !== 'function') {
            return;
        }
        navigator.wakeLock.request('screen').then(function(sentinel) {
            wakeLock = sentinel;
            if (wakeLock && typeof wakeLock.addEventListener === 'function') {
                wakeLock.addEventListener('release', function() {
                    wakeLock = null;
                });
            }
        }).catch(function() {
            wakeLock = null;
        });
    }

    function ekranKilidiBirak() {
        if (wakeLock && typeof wakeLock.release === 'function') {
            wakeLock.release().catch(function() {});
        }
        wakeLock = null;
    }

    function tamEkranButonuGuncelle() {
        if (!tamEkranBtn) return;
        var tamEkranda = Boolean(document.fullscreenElement || document.webkitFullscreenElement);
        tamEkranBtn.textContent = tamEkranda ? 'Tam Ekrandan Çık' : 'Tam Ekran';
    }

    if (tamEkranBtn) {
        tamEkranBtn.addEventListener('click', function() {
            var acik = Boolean(document.fullscreenElement || document.webkitFullscreenElement);
            try {
                if (!acik) {
                    var el = document.documentElement;
                    if (el.requestFullscreen) {
                        el.requestFullscreen().catch(function() {});
                    } else if (el.webkitRequestFullscreen) {
                        el.webkitRequestFullscreen();
                    }
                } else {
                    if (document.exitFullscreen) {
                        document.exitFullscreen().catch(function() {});
                    } else if (document.webkitExitFullscreen) {
                        document.webkitExitFullscreen();
                    }
                }
            } catch (e) {}
        });
        document.addEventListener('fullscreenchange', tamEkranButonuGuncelle);
        document.addEventListener('webkitfullscreenchange', tamEkranButonuGuncelle);
    }

    // ---- 3) WEB AUDIO API ÇOK KANALLI STEREO ORTAM SESİ MİKSERİ ----
    var MIKSER_STORAGE_KEY = 'qb_pomo_mikser_v1';
    var VARSAYILAN_KANALLAR = {
        yagmur:     { ses: 70, aktif: false },
        somine:     { ses: 55, aktif: false },
        orman:      { ses: 50, aktif: false },
        kafe:       { ses: 45, aktif: false },
        gece:       { ses: 45, aktif: false },
        kahverengi: { ses: 60, aktif: false }
    };

    var audioCtx = null;
    var compressor = null;
    var masterGain = null;
    var tamponHavuzu = {};
    var aktifKanallar = {};
    var sesSeviyesi = sesSlider ? (Number(sesSlider.value || 65) / 100) : 0.65;
    var mikserDurum = mikserDurumuYukle();

    function mikserVarsayilanKopyala() {
        var kopya = { master: 65, kanallar: {} };
        Object.keys(VARSAYILAN_KANALLAR).forEach(function(kod) {
            kopya.kanallar[kod] = {
                ses: VARSAYILAN_KANALLAR[kod].ses,
                aktif: false
            };
        });
        return kopya;
    }

    function mikserDurumuYukle() {
        var sonuc = mikserVarsayilanKopyala();
        try {
            var ham = localStorage.getItem(MIKSER_STORAGE_KEY);
            if (!ham) return sonuc;
            var parsed = JSON.parse(ham);
            if (!parsed || typeof parsed !== 'object') return sonuc;
            if (typeof parsed.master === 'number' && isFinite(parsed.master)) {
                sonuc.master = Math.max(0, Math.min(100, Math.round(parsed.master)));
            }
            if (parsed.kanallar && typeof parsed.kanallar === 'object') {
                Object.keys(VARSAYILAN_KANALLAR).forEach(function(kod) {
                    var k = parsed.kanallar[kod];
                    if (k && typeof k === 'object') {
                        var s = Number(k.ses);
                        sonuc.kanallar[kod].ses = isFinite(s)
                            ? Math.max(0, Math.min(100, Math.round(s)))
                            : VARSAYILAN_KANALLAR[kod].ses;
                        sonuc.kanallar[kod].aktif = Boolean(k.aktif);
                    }
                });
            }
        } catch (e) {}
        return sonuc;
    }

    function mikserDurumuKaydet() {
        try {
            localStorage.setItem(MIKSER_STORAGE_KEY, JSON.stringify(mikserDurum));
        } catch (e) {}
    }

    function hedefSesKazanciHesapla(oran) {
        var guvenli = Math.max(0, Math.min(1, Number(oran) || 0));
        if (guvenli <= 0) return 0.0001;
        return Math.min(0.45, Math.max(0.0001, guvenli * 0.45));
    }

    function kanalKazanciHesapla(yuzde) {
        var oran = Math.max(0, Math.min(100, Number(yuzde) || 0)) / 100;
        if (oran <= 0) return 0.0001;
        return Math.max(0.0001, Math.min(1.0, Math.pow(oran, 1.35)));
    }

    function sesBaglamiHazirla() {
        if (!audioCtx) {
            var Ctx = window.AudioContext || window.webkitAudioContext;
            if (!Ctx) return null;
            audioCtx = window._qbAudioCtx || new Ctx();
            window._qbAudioCtx = audioCtx;
        }
        if (!masterGain || masterGain.context !== audioCtx) {
            compressor = audioCtx.createDynamicsCompressor();
            compressor.threshold.setValueAtTime(-18, audioCtx.currentTime);
            compressor.knee.setValueAtTime(24, audioCtx.currentTime);
            compressor.ratio.setValueAtTime(4, audioCtx.currentTime);
            compressor.attack.setValueAtTime(0.015, audioCtx.currentTime);
            compressor.release.setValueAtTime(0.25, audioCtx.currentTime);

            masterGain = audioCtx.createGain();
            masterGain.gain.setValueAtTime(hedefSesKazanciHesapla(sesSeviyesi), audioCtx.currentTime);

            compressor.connect(masterGain);
            masterGain.connect(audioCtx.destination);
        }
        if (audioCtx.state === 'suspended' && typeof audioCtx.resume === 'function') {
            audioCtx.resume().catch(function() {});
        }
        return audioCtx;
    }

    function stereoCrossfadeUygula(sol, sag, uzunluk, sampleRate) {
        var gecis = Math.min(Math.floor(sampleRate * 1.0), Math.floor(uzunluk / 6));
        for (var i = 0; i < gecis; i++) {
            var oran = i / gecis;
            var solBas = sol[i];
            var solSon = sol[uzunluk - gecis + i];
            sol[i] = (solBas * oran) + (solSon * (1 - oran));

            var sagBas = sag[i];
            var sagSon = sag[uzunluk - gecis + i];
            sag[i] = (sagBas * oran) + (sagSon * (1 - oran));
        }
    }

    function stereoTamponGetir(ctx, tip) {
        if (tamponHavuzu[tip] && tamponHavuzu[tip].sampleRate === ctx.sampleRate) {
            return tamponHavuzu[tip];
        }

        var sureSn = 9.2;
        if (tip === 'stereoKahverengi') sureSn = 9.6;
        else if (tip === 'stereoDamlaDoku') sureSn = 8.8;

        var uzunluk = Math.floor(ctx.sampleRate * sureSn);
        var buffer = ctx.createBuffer(2, uzunluk, ctx.sampleRate);
        var sol = buffer.getChannelData(0);
        var sag = buffer.getChannelData(1);

        if (tip === 'stereoKahverengi') {
            var sonL = 0;
            var sonR = 0;
            for (var i = 0; i < uzunluk; i++) {
                var wL = Math.random() * 2 - 1;
                var wR = Math.random() * 2 - 1;
                sonL = (sonL + (0.018 * wL)) / 1.018;
                sonR = (sonR + (0.018 * wR)) / 1.018;
                sol[i] = Math.max(-0.9, Math.min(0.9, sonL * 3.1));
                sag[i] = Math.max(-0.9, Math.min(0.9, sonR * 3.1));
            }
        } else if (tip === 'stereoDamlaDoku') {
            var indeks = 0;
            while (indeks < uzunluk) {
                indeks += Math.floor((0.015 + Math.random() * 0.085) * ctx.sampleRate);
                if (indeks >= uzunluk) break;
                var kanalSec = Math.random() < 0.5 ? sol : sag;
                var genlik = 0.14 + Math.random() * 0.28;
                var darbeBoy = Math.floor((0.002 + Math.random() * 0.0035) * ctx.sampleRate);
                for (var d = 0; d < darbeBoy && (indeks + d) < uzunluk; d++) {
                    var zarf = Math.exp(-d / (darbeBoy * 0.35));
                    kanalSec[indeks + d] += (Math.random() * 2 - 1) * genlik * zarf;
                }
            }
        } else {
            // Gerçek stereo Paul Kellet pembe gürültü
            var l0 = 0, l1 = 0, l2 = 0, l3 = 0, l4 = 0, l5 = 0, l6 = 0;
            var r0 = 0, r1 = 0, r2 = 0, r3 = 0, r4 = 0, r5 = 0, r6 = 0;
            for (var k = 0; k < uzunluk; k++) {
                var wl = Math.random() * 2 - 1;
                l0 = 0.99886 * l0 + wl * 0.0555179;
                l1 = 0.99332 * l1 + wl * 0.0750759;
                l2 = 0.96900 * l2 + wl * 0.1538520;
                l3 = 0.86650 * l3 + wl * 0.3104856;
                l4 = 0.55000 * l4 + wl * 0.5329522;
                l5 = -0.7616 * l5 - wl * 0.0168980;
                sol[k] = (l0 + l1 + l2 + l3 + l4 + l5 + l6 + wl * 0.5362) * 0.08;
                l6 = wl * 0.115926;

                var wr = Math.random() * 2 - 1;
                r0 = 0.99886 * r0 + wr * 0.0555179;
                r1 = 0.99332 * r1 + wr * 0.0750759;
                r2 = 0.96900 * r2 + wr * 0.1538520;
                r3 = 0.86650 * r3 + wr * 0.3104856;
                r4 = 0.55000 * r4 + wr * 0.5329522;
                r5 = -0.7616 * r5 - wr * 0.0168980;
                sag[k] = (r0 + r1 + r2 + r3 + r4 + r5 + r6 + wr * 0.5362) * 0.08;
                r6 = wr * 0.115926;
            }
        }

        stereoCrossfadeUygula(sol, sag, uzunluk, ctx.sampleRate);
        tamponHavuzu[tip] = buffer;
        return buffer;
    }

    function kisaGurultuTamponuUret(ctx, sureSn) {
        var uzunluk = Math.max(64, Math.floor(ctx.sampleRate * sureSn));
        var buffer = ctx.createBuffer(1, uzunluk, ctx.sampleRate);
        var data = buffer.getChannelData(0);
        for (var i = 0; i < uzunluk; i++) {
            var zarf = Math.exp(-i / (uzunluk * 0.28));
            data[i] = (Math.random() * 2 - 1) * zarf;
        }
        return buffer;
    }

    function pannerOlustur(ctx, panDeger) {
        if (typeof ctx.createStereoPanner === 'function') {
            var p = ctx.createStereoPanner();
            p.pan.setValueAtTime(Math.max(-1, Math.min(1, panDeger)), ctx.currentTime);
            return p;
        }
        var g = ctx.createGain();
        return g;
    }

    function zamanlayiciEkle(kanalObj, fn, gecikmeMs) {
        var id = setTimeout(function() {
            if (!kanalObj.acik) return;
            fn();
        }, gecikmeMs);
        kanalObj.zamanlayicilar.push(id);
        return id;
    }

    function yagmurKanaliKur(ctx, kanalObj, hedefGain) {
        var simdi = ctx.currentTime;
        var kaynaklar = kanalObj.kaynaklar;

        // Katman 1: Stereo pembe gürültü tabanı (bandpass/highpass + yumuşak lowpass + LFO)
        var tabanSrc = ctx.createBufferSource();
        tabanSrc.buffer = stereoTamponGetir(ctx, 'stereoPembe');
        tabanSrc.loop = true;

        var hp = ctx.createBiquadFilter();
        hp.type = 'highpass';
        hp.frequency.setValueAtTime(175, simdi);
        hp.Q.setValueAtTime(0.55, simdi);

        var lp = ctx.createBiquadFilter();
        lp.type = 'lowpass';
        lp.frequency.setValueAtTime(1350, simdi);
        lp.Q.setValueAtTime(0.55, simdi);

        var tabanGain = ctx.createGain();
        tabanGain.gain.setValueAtTime(0.75, simdi);

        var lfoFrek = ctx.createOscillator();
        var lfoFrekKazanc = ctx.createGain();
        lfoFrek.type = 'sine';
        lfoFrek.frequency.setValueAtTime(0.085, simdi);
        lfoFrekKazanc.gain.setValueAtTime(260, simdi);
        lfoFrek.connect(lfoFrekKazanc);
        lfoFrekKazanc.connect(lp.frequency);

        var lfoGenlik = ctx.createOscillator();
        var lfoGenlikKazanc = ctx.createGain();
        lfoGenlik.type = 'sine';
        lfoGenlik.frequency.setValueAtTime(0.055, simdi);
        lfoGenlikKazanc.gain.setValueAtTime(0.14, simdi);
        lfoGenlik.connect(lfoGenlikKazanc);
        lfoGenlikKazanc.connect(tabanGain.gain);

        tabanSrc.connect(hp);
        hp.connect(lp);
        lp.connect(tabanGain);
        tabanGain.connect(hedefGain);

        tabanSrc.start(simdi);
        lfoFrek.start(simdi);
        lfoGenlik.start(simdi);
        kaynaklar.push(tabanSrc, lfoFrek, lfoGenlik);

        // Katman 2: Çok hafif derinden gelen yumuşak hava/gök uğultusu
        var ugultuSrc = ctx.createBufferSource();
        ugultuSrc.buffer = stereoTamponGetir(ctx, 'stereoKahverengi');
        ugultuSrc.loop = true;

        var ugultuLp = ctx.createBiquadFilter();
        ugultuLp.type = 'lowpass';
        ugultuLp.frequency.setValueAtTime(135, simdi);
        ugultuLp.Q.setValueAtTime(0.7, simdi);

        var ugultuGain = ctx.createGain();
        ugultuGain.gain.setValueAtTime(0.26, simdi);

        var ugultuLfo = ctx.createOscillator();
        var ugultuLfoG = ctx.createGain();
        ugultuLfo.type = 'sine';
        ugultuLfo.frequency.setValueAtTime(0.04, simdi);
        ugultuLfoG.gain.setValueAtTime(0.08, simdi);
        ugultuLfo.connect(ugultuLfoG);
        ugultuLfoG.connect(ugultuGain.gain);

        ugultuSrc.connect(ugultuLp);
        ugultuLp.connect(ugultuGain);
        ugultuGain.connect(hedefGain);

        ugultuSrc.start(simdi);
        ugultuLfo.start(simdi);
        kaynaklar.push(ugultuSrc, ugultuLfo);

        // Katman 3: Sürekli ince damla dokusu + rastgele stereo damla darbeleri
        var damlaSrc = ctx.createBufferSource();
        damlaSrc.buffer = stereoTamponGetir(ctx, 'stereoDamlaDoku');
        damlaSrc.loop = true;

        var damlaBp = ctx.createBiquadFilter();
        damlaBp.type = 'bandpass';
        damlaBp.frequency.setValueAtTime(2200, simdi);
        damlaBp.Q.setValueAtTime(0.9, simdi);

        var damlaLp = ctx.createBiquadFilter();
        damlaLp.type = 'lowpass';
        damlaLp.frequency.setValueAtTime(4200, simdi);

        var damlaGain = ctx.createGain();
        damlaGain.gain.setValueAtTime(0.32, simdi);

        damlaSrc.connect(damlaBp);
        damlaBp.connect(damlaLp);
        damlaLp.connect(damlaGain);
        damlaGain.connect(hedefGain);
        damlaSrc.start(simdi);
        kaynaklar.push(damlaSrc);

        function damlaDarbesiTetikle() {
            if (!kanalObj.acik || !audioCtx) return;
            var t = audioCtx.currentTime;
            var darbe = audioCtx.createBufferSource();
            darbe.buffer = kisaGurultuTamponuUret(audioCtx, 0.022);

            var bp = audioCtx.createBiquadFilter();
            bp.type = 'bandpass';
            bp.frequency.setValueAtTime(1800 + Math.random() * 1600, t);
            bp.Q.setValueAtTime(2.6, t);

            var pan = pannerOlustur(audioCtx, (Math.random() * 1.4) - 0.7);
            var g = audioCtx.createGain();
            var pk = 0.06 + Math.random() * 0.08;
            g.gain.setValueAtTime(0.0001, t);
            g.gain.linearRampToValueAtTime(pk, t + 0.003);
            g.gain.exponentialRampToValueAtTime(0.0001, t + 0.024);

            darbe.connect(bp);
            bp.connect(pan);
            pan.connect(g);
            g.connect(hedefGain);
            darbe.start(t);
            darbe.stop(t + 0.028);

            zamanlayiciEkle(kanalObj, damlaDarbesiTetikle, 220 + Math.random() * 330);
        }

        zamanlayiciEkle(kanalObj, damlaDarbesiTetikle, 180 + Math.random() * 260);
    }

    function somineKanaliKur(ctx, kanalObj, hedefGain) {
        var simdi = ctx.currentTime;
        var kaynaklar = kanalObj.kaynaklar;

        // Sıcak düşük frekanslı alev uğultusu
        var alevSrc = ctx.createBufferSource();
        alevSrc.buffer = stereoTamponGetir(ctx, 'stereoKahverengi');
        alevSrc.loop = true;

        var alevLp = ctx.createBiquadFilter();
        alevLp.type = 'lowpass';
        alevLp.frequency.setValueAtTime(230, simdi);
        alevLp.Q.setValueAtTime(0.85, simdi);

        var alevGain = ctx.createGain();
        alevGain.gain.setValueAtTime(0.75, simdi);

        var govdeBp = ctx.createBiquadFilter();
        govdeBp.type = 'bandpass';
        govdeBp.frequency.setValueAtTime(330, simdi);
        govdeBp.Q.setValueAtTime(1.1, simdi);

        var govdeGain = ctx.createGain();
        govdeGain.gain.setValueAtTime(0.22, simdi);

        var titreme1 = ctx.createOscillator();
        var titreme1G = ctx.createGain();
        titreme1.type = 'sine';
        titreme1.frequency.setValueAtTime(0.21, simdi);
        titreme1G.gain.setValueAtTime(45, simdi);
        titreme1.connect(titreme1G);
        titreme1G.connect(alevLp.frequency);

        var titreme2 = ctx.createOscillator();
        var titreme2G = ctx.createGain();
        titreme2.type = 'sine';
        titreme2.frequency.setValueAtTime(0.34, simdi);
        titreme2G.gain.setValueAtTime(0.14, simdi);
        titreme2.connect(titreme2G);
        titreme2G.connect(alevGain.gain);

        alevSrc.connect(alevLp);
        alevLp.connect(alevGain);
        alevGain.connect(hedefGain);

        alevSrc.connect(govdeBp);
        govdeBp.connect(govdeGain);
        govdeGain.connect(hedefGain);

        alevSrc.start(simdi);
        titreme1.start(simdi);
        titreme2.start(simdi);
        kaynaklar.push(alevSrc, titreme1, titreme2);

        // Rastgele stereo odun çıtırtısı
        function citirtiTetikle() {
            if (!kanalObj.acik || !audioCtx) return;
            var adet = 1 + Math.floor(Math.random() * 3);
            for (var c = 0; c < adet; c++) {
                (function(ofsetMs) {
                    zamanlayiciEkle(kanalObj, function() {
                        if (!kanalObj.acik || !audioCtx) return;
                        var t = audioCtx.currentTime;
                        var sure = 0.010 + Math.random() * 0.016;
                        var src = audioCtx.createBufferSource();
                        src.buffer = kisaGurultuTamponuUret(audioCtx, sure);

                        var hp = audioCtx.createBiquadFilter();
                        hp.type = 'highpass';
                        hp.frequency.setValueAtTime(950, t);

                        var bp = audioCtx.createBiquadFilter();
                        bp.type = 'bandpass';
                        bp.frequency.setValueAtTime(1500 + Math.random() * 1700, t);
                        bp.Q.setValueAtTime(2.2, t);

                        var pan = pannerOlustur(audioCtx, (Math.random() * 1.3) - 0.65);
                        var g = audioCtx.createGain();
                        var tepe = 0.14 + Math.random() * 0.22;
                        g.gain.setValueAtTime(0.0001, t);
                        g.gain.linearRampToValueAtTime(tepe, t + 0.002);
                        g.gain.exponentialRampToValueAtTime(0.0001, t + sure);

                        src.connect(hp);
                        hp.connect(bp);
                        bp.connect(pan);
                        pan.connect(g);
                        g.connect(hedefGain);
                        src.start(t);
                        src.stop(t + sure + 0.005);
                    }, ofsetMs);
                })(c * (22 + Math.random() * 55));
            }

            zamanlayiciEkle(kanalObj, citirtiTetikle, 180 + Math.random() * 670);
        }

        zamanlayiciEkle(kanalObj, citirtiTetikle, 240 + Math.random() * 360);
    }

    function ormanKanaliKur(ctx, kanalObj, hedefGain) {
        var simdi = ctx.currentTime;
        var kaynaklar = kanalObj.kaynaklar;
        var tampon = stereoTamponGetir(ctx, 'stereoPembe');

        function ruzgarKoluKur(bpFreq, qVal, lfoHiz, lfoDerinlik, panDeger, kazancDeger) {
            var src = ctx.createBufferSource();
            src.buffer = tampon;
            src.loop = true;

            var bp = ctx.createBiquadFilter();
            bp.type = 'bandpass';
            bp.frequency.setValueAtTime(bpFreq, simdi);
            bp.Q.setValueAtTime(qVal, simdi);

            var lp = ctx.createBiquadFilter();
            lp.type = 'lowpass';
            lp.frequency.setValueAtTime(1650, simdi);

            var lfo = ctx.createOscillator();
            var lfoG = ctx.createGain();
            lfo.type = 'sine';
            lfo.frequency.setValueAtTime(lfoHiz, simdi);
            lfoG.gain.setValueAtTime(lfoDerinlik, simdi);
            lfo.connect(lfoG);
            lfoG.connect(bp.frequency);

            var pan = pannerOlustur(ctx, panDeger);
            var g = ctx.createGain();
            g.gain.setValueAtTime(kazancDeger, simdi);

            src.connect(bp);
            bp.connect(lp);
            lp.connect(pan);
            pan.connect(g);
            g.connect(hedefGain);

            src.start(simdi);
            lfo.start(simdi);
            kaynaklar.push(src, lfo);
        }

        ruzgarKoluKur(410, 1.35, 0.065, 175, -0.45, 0.56);
        ruzgarKoluKur(670, 1.5,  0.105, 230,  0.45, 0.50);

        // Seyrek aralıklarla çok yumuşak, uzaktan gelen harmonik kuş/esinti tonu
        function kusEsintiTetikle() {
            if (!kanalObj.acik || !audioCtx) return;
            var notalar = Math.random() < 0.55 ? 2 : 1;
            var panYon = (Math.random() * 1.3) - 0.65;
            for (var n = 0; n < notalar; n++) {
                (function(gecikme) {
                    zamanlayiciEkle(kanalObj, function() {
                        if (!kanalObj.acik || !audioCtx) return;
                        var t = audioCtx.currentTime;
                        var osc = audioCtx.createOscillator();
                        osc.type = 'sine';
                        var f1 = 1550 + Math.random() * 520;
                        var f2 = f1 + (Math.random() < 0.5 ? 180 : -140);
                        osc.frequency.setValueAtTime(f1, t);
                        osc.frequency.exponentialRampToValueAtTime(Math.max(900, f2), t + 0.11);

                        var lp = audioCtx.createBiquadFilter();
                        lp.type = 'lowpass';
                        lp.frequency.setValueAtTime(2500, t);

                        var pan = pannerOlustur(audioCtx, panYon);
                        var g = audioCtx.createGain();
                        var seviye = 0.025 + Math.random() * 0.02;
                        g.gain.setValueAtTime(0.0001, t);
                        g.gain.linearRampToValueAtTime(seviye, t + 0.025);
                        g.gain.exponentialRampToValueAtTime(0.0001, t + 0.13);

                        osc.connect(lp);
                        lp.connect(pan);
                        pan.connect(g);
                        g.connect(hedefGain);
                        osc.start(t);
                        osc.stop(t + 0.15);
                    }, gecikme);
                })(n * 165);
            }

            zamanlayiciEkle(kanalObj, kusEsintiTetikle, 3800 + Math.random() * 4700);
        }

        zamanlayiciEkle(kanalObj, kusEsintiTetikle, 2400 + Math.random() * 3000);
    }

    function kafeKanaliKur(ctx, kanalObj, hedefGain) {
        var simdi = ctx.currentTime;
        var kaynaklar = kanalObj.kaynaklar;

        // Sıcak kapalı mekân ambiyansı
        var pembeSrc = ctx.createBufferSource();
        pembeSrc.buffer = stereoTamponGetir(ctx, 'stereoPembe');
        pembeSrc.loop = true;

        var hp = ctx.createBiquadFilter();
        hp.type = 'highpass';
        hp.frequency.setValueAtTime(115, simdi);

        var lp = ctx.createBiquadFilter();
        lp.type = 'lowpass';
        lp.frequency.setValueAtTime(920, simdi);

        var bp1 = ctx.createBiquadFilter();
        bp1.type = 'bandpass';
        bp1.frequency.setValueAtTime(310, simdi);
        bp1.Q.setValueAtTime(1.25, simdi);

        var bp2 = ctx.createBiquadFilter();
        bp2.type = 'bandpass';
        bp2.frequency.setValueAtTime(560, simdi);
        bp2.Q.setValueAtTime(1.45, simdi);

        var g1 = ctx.createGain();
        g1.gain.setValueAtTime(0.55, simdi);
        var g2 = ctx.createGain();
        g2.gain.setValueAtTime(0.45, simdi);

        var lfo1 = ctx.createOscillator();
        var lfo1G = ctx.createGain();
        lfo1.type = 'sine';
        lfo1.frequency.setValueAtTime(0.12, simdi);
        lfo1G.gain.setValueAtTime(0.12, simdi);
        lfo1.connect(lfo1G);
        lfo1G.connect(g1.gain);

        var lfo2 = ctx.createOscillator();
        var lfo2G = ctx.createGain();
        lfo2.type = 'sine';
        lfo2.frequency.setValueAtTime(0.18, simdi);
        lfo2G.gain.setValueAtTime(0.10, simdi);
        lfo2.connect(lfo2G);
        lfo2G.connect(g2.gain);

        pembeSrc.connect(hp);
        hp.connect(lp);
        lp.connect(bp1);
        lp.connect(bp2);
        bp1.connect(g1);
        bp2.connect(g2);
        g1.connect(hedefGain);
        g2.connect(hedefGain);

        // Oda sıcaklığı alt katmanı
        var odaSrc = ctx.createBufferSource();
        odaSrc.buffer = stereoTamponGetir(ctx, 'stereoKahverengi');
        odaSrc.loop = true;

        var odaLp = ctx.createBiquadFilter();
        odaLp.type = 'lowpass';
        odaLp.frequency.setValueAtTime(200, simdi);

        var odaG = ctx.createGain();
        odaG.gain.setValueAtTime(0.22, simdi);

        odaSrc.connect(odaLp);
        odaLp.connect(odaG);
        odaG.connect(hedefGain);

        pembeSrc.start(simdi);
        odaSrc.start(simdi);
        lfo1.start(simdi);
        lfo2.start(simdi);
        kaynaklar.push(pembeSrc, odaSrc, lfo1, lfo2);

        var sayfaSirasi = true;
        function kafeDokunusuTetikle() {
            if (!kanalObj.acik || !audioCtx) return;
            var t = audioCtx.currentTime;
            var pan = pannerOlustur(audioCtx, (Math.random() * 1.2) - 0.6);

            if (sayfaSirasi) {
                // Hafif sayfa çevirme hışırtısı
                var src = audioCtx.createBufferSource();
                src.buffer = kisaGurultuTamponuUret(audioCtx, 0.13);
                var bp = audioCtx.createBiquadFilter();
                bp.type = 'bandpass';
                bp.frequency.setValueAtTime(1500, t);
                bp.Q.setValueAtTime(1.1, t);

                var g = audioCtx.createGain();
                g.gain.setValueAtTime(0.0001, t);
                g.gain.linearRampToValueAtTime(0.045, t + 0.03);
                g.gain.exponentialRampToValueAtTime(0.0001, t + 0.13);

                src.connect(bp);
                bp.connect(pan);
                pan.connect(g);
                g.connect(hedefGain);
                src.start(t);
                src.stop(t + 0.14);
            } else {
                // Çok hafif fincan porselen tınısı
                [2150, 3380].forEach(function(fr, idx) {
                    var osc = audioCtx.createOscillator();
                    osc.type = 'sine';
                    osc.frequency.setValueAtTime(fr, t);
                    var g = audioCtx.createGain();
                    var pk = idx === 0 ? 0.028 : 0.016;
                    g.gain.setValueAtTime(0.0001, t);
                    g.gain.linearRampToValueAtTime(pk, t + 0.005);
                    g.gain.exponentialRampToValueAtTime(0.0001, t + 0.18);
                    osc.connect(pan);
                    pan.connect(g);
                    g.connect(hedefGain);
                    osc.start(t);
                    osc.stop(t + 0.2);
                });
            }
            sayfaSirasi = !sayfaSirasi;
            zamanlayiciEkle(kanalObj, kafeDokunusuTetikle, 3200 + Math.random() * 4600);
        }

        zamanlayiciEkle(kanalObj, kafeDokunusuTetikle, 2200 + Math.random() * 2800);
    }

    function geceKanaliKur(ctx, kanalObj, hedefGain) {
        var simdi = ctx.currentTime;
        var kaynaklar = kanalObj.kaynaklar;

        // Hafif gece esintisi
        var esintiSrc = ctx.createBufferSource();
        esintiSrc.buffer = stereoTamponGetir(ctx, 'stereoKahverengi');
        esintiSrc.loop = true;

        var pembeEsinti = ctx.createBufferSource();
        pembeEsinti.buffer = stereoTamponGetir(ctx, 'stereoPembe');
        pembeEsinti.loop = true;

        var bp = ctx.createBiquadFilter();
        bp.type = 'bandpass';
        bp.frequency.setValueAtTime(270, simdi);
        bp.Q.setValueAtTime(0.8, simdi);

        var lp = ctx.createBiquadFilter();
        lp.type = 'lowpass';
        lp.frequency.setValueAtTime(620, simdi);

        var esintiGain = ctx.createGain();
        esintiGain.gain.setValueAtTime(0.45, simdi);

        var esintiLfo = ctx.createOscillator();
        var esintiLfoG = ctx.createGain();
        esintiLfo.type = 'sine';
        esintiLfo.frequency.setValueAtTime(0.075, simdi);
        esintiLfoG.gain.setValueAtTime(0.12, simdi);
        esintiLfo.connect(esintiLfoG);
        esintiLfoG.connect(esintiGain.gain);

        esintiSrc.connect(bp);
        pembeEsinti.connect(bp);
        bp.connect(lp);
        lp.connect(esintiGain);
        esintiGain.connect(hedefGain);

        esintiSrc.start(simdi);
        pembeEsinti.start(simdi);
        esintiLfo.start(simdi);
        kaynaklar.push(esintiSrc, pembeEsinti, esintiLfo);

        // Yumuşak, kulak tırmalamayan stereo cırcır böceği tınıları
        function circirDongusuKur(panDeger, merkezFrekans, ilkGecikme) {
            function darbeSerisi() {
                if (!kanalObj.acik || !audioCtx) return;
                var adet = 3 + Math.floor(Math.random() * 2);
                for (var i = 0; i < adet; i++) {
                    (function(gecikmeMs) {
                        zamanlayiciEkle(kanalObj, function() {
                            if (!kanalObj.acik || !audioCtx) return;
                            var t = audioCtx.currentTime;
                            var osc = audioCtx.createOscillator();
                            osc.type = 'sine';
                            osc.frequency.setValueAtTime(merkezFrekans + (Math.random() * 45 - 22), t);

                            var cLp = audioCtx.createBiquadFilter();
                            cLp.type = 'lowpass';
                            cLp.frequency.setValueAtTime(4200, t);

                            var pan = pannerOlustur(audioCtx, panDeger);
                            var g = audioCtx.createGain();
                            var pk = 0.014 + Math.random() * 0.010;
                            g.gain.setValueAtTime(0.0001, t);
                            g.gain.linearRampToValueAtTime(pk, t + 0.007);
                            g.gain.exponentialRampToValueAtTime(0.0001, t + 0.026);

                            osc.connect(cLp);
                            cLp.connect(pan);
                            pan.connect(g);
                            g.connect(hedefGain);
                            osc.start(t);
                            osc.stop(t + 0.032);
                        }, gecikmeMs);
                    })(i * 44);
                }

                zamanlayiciEkle(kanalObj, darbeSerisi, 1100 + Math.random() * 1100);
            }
            zamanlayiciEkle(kanalObj, darbeSerisi, ilkGecikme);
        }

        circirDongusuKur(-0.5, 3820, 350);
        circirDongusuKur(0.5, 3940, 950);
    }

    function kahverengiKanaliKur(ctx, kanalObj, hedefGain) {
        var simdi = ctx.currentTime;
        var src = ctx.createBufferSource();
        src.buffer = stereoTamponGetir(ctx, 'stereoKahverengi');
        src.loop = true;

        var lp = ctx.createBiquadFilter();
        lp.type = 'lowpass';
        lp.frequency.setValueAtTime(350, simdi);
        lp.Q.setValueAtTime(0.55, simdi);

        var shelf = ctx.createBiquadFilter();
        shelf.type = 'lowshelf';
        shelf.frequency.setValueAtTime(115, simdi);
        shelf.gain.setValueAtTime(2.5, simdi);

        src.connect(lp);
        lp.connect(shelf);
        shelf.connect(hedefGain);

        src.start(simdi);
        kanalObj.kaynaklar.push(src);
    }

    function mikserArayuzunuSenkronla() {
        var calanSayisi = 0;
        var kayitliAktifVar = false;

        kanalKartlari.forEach(function(kKart) {
            var kod = kKart.getAttribute('data-ses-kanal') || '';
            var durum = mikserDurum.kanallar[kod] || { ses: 50, aktif: false };
            var caliyorMu = Boolean(aktifKanallar[kod] && aktifKanallar[kod].acik);

            if (caliyorMu) calanSayisi++;
            if (durum.aktif) kayitliAktifVar = true;

            kKart.classList.toggle('aktif', caliyorMu);
            var toggleBtn = kKart.querySelector('[data-kanal-toggle]');
            if (toggleBtn) {
                toggleBtn.setAttribute('aria-pressed', caliyorMu ? 'true' : 'false');
            }
            var slider = kKart.querySelector('[data-kanal-slider]');
            if (slider) {
                slider.value = String(durum.ses);
            }
            var yuzdeEl = kKart.querySelector('[data-kanal-yuzde]');
            if (yuzdeEl) {
                yuzdeEl.textContent = '%' + durum.ses;
            }
        });

        if (sesSlider) {
            sesSlider.value = String(mikserDurum.master);
        }
        if (sesDegerEl) {
            sesDegerEl.textContent = '%' + mikserDurum.master;
        }
        if (aktifKanalSayac) {
            aktifKanalSayac.textContent = calanSayisi > 0 ? (calanSayisi + ' kanal aktif') : 'Sessiz';
            aktifKanalSayac.classList.toggle('aktif', calanSayisi > 0);
        }
        if (tumunuSusturBtn) {
            tumunuSusturBtn.disabled = calanSayisi === 0;
        }
        if (sonMiksBtn) {
            sonMiksBtn.hidden = !(calanSayisi === 0 && kayitliAktifVar);
        }
    }

    function kanaliKapat(kod, durumuKaydet) {
        var kanalObj = aktifKanallar[kod];
        if (!kanalObj) {
            if (durumuKaydet && mikserDurum.kanallar[kod]) {
                mikserDurum.kanallar[kod].aktif = false;
                mikserDurumuKaydet();
            }
            mikserArayuzunuSenkronla();
            return;
        }

        delete aktifKanallar[kod];
        kanalObj.acik = false;
        (kanalObj.zamanlayicilar || []).forEach(function(zId) {
            clearTimeout(zId);
        });
        kanalObj.zamanlayicilar = [];

        if (durumuKaydet && mikserDurum.kanallar[kod]) {
            mikserDurum.kanallar[kod].aktif = false;
            mikserDurumuKaydet();
        }
        mikserArayuzunuSenkronla();

        var dugumDurdur = function() {
            (kanalObj.kaynaklar || []).forEach(function(k) {
                try { k.stop(); } catch (e) {}
                try { k.disconnect(); } catch (e) {}
            });
            if (kanalObj.kazanc) {
                try { kanalObj.kazanc.disconnect(); } catch (e) {}
            }
        };

        if (audioCtx && kanalObj.kazanc) {
            var simdi = audioCtx.currentTime;
            try {
                kanalObj.kazanc.gain.cancelScheduledValues(simdi);
                kanalObj.kazanc.gain.setValueAtTime(Math.max(0.0001, kanalObj.kazanc.gain.value || 0.001), simdi);
                kanalObj.kazanc.gain.linearRampToValueAtTime(0.0001, simdi + 0.32);
                setTimeout(dugumDurdur, 360);
                return;
            } catch (e) {}
        }
        dugumDurdur();
    }

    function kanaliAc(kod, durumuKaydet) {
        if (!VARSAYILAN_KANALLAR[kod]) return;
        if (aktifKanallar[kod] && aktifKanallar[kod].acik) return;

        var ctx = sesBaglamiHazirla();
        if (!ctx || !compressor) return;

        var simdi = ctx.currentTime;
        var sesYuzde = mikserDurum.kanallar[kod] ? mikserDurum.kanallar[kod].ses : VARSAYILAN_KANALLAR[kod].ses;
        var hedefKazanc = kanalKazanciHesapla(sesYuzde);

        var kanalGain = ctx.createGain();
        kanalGain.gain.setValueAtTime(0.0001, simdi);
        kanalGain.gain.linearRampToValueAtTime(hedefKazanc, simdi + 0.45);
        kanalGain.connect(compressor);

        var kanalObj = {
            kod: kod,
            acik: true,
            kazanc: kanalGain,
            kaynaklar: [],
            zamanlayicilar: []
        };

        if (kod === 'yagmur') yagmurKanaliKur(ctx, kanalObj, kanalGain);
        else if (kod === 'somine') somineKanaliKur(ctx, kanalObj, kanalGain);
        else if (kod === 'orman') ormanKanaliKur(ctx, kanalObj, kanalGain);
        else if (kod === 'kafe') kafeKanaliKur(ctx, kanalObj, kanalGain);
        else if (kod === 'gece') geceKanaliKur(ctx, kanalObj, kanalGain);
        else if (kod === 'kahverengi') kahverengiKanaliKur(ctx, kanalObj, kanalGain);

        aktifKanallar[kod] = kanalObj;

        if (durumuKaydet && mikserDurum.kanallar[kod]) {
            mikserDurum.kanallar[kod].aktif = true;
            mikserDurumuKaydet();
        }
        mikserArayuzunuSenkronla();
    }

    function tumKanallariSustur(tercihiSifirla) {
        Object.keys(aktifKanallar).forEach(function(kod) {
            kanaliKapat(kod, Boolean(tercihiSifirla));
        });
        if (tercihiSifirla) {
            Object.keys(mikserDurum.kanallar).forEach(function(kod) {
                mikserDurum.kanallar[kod].aktif = false;
            });
            mikserDurumuKaydet();
        }
        mikserArayuzunuSenkronla();
    }

    function odakSesiniDurdur() {
        tumKanallariSustur(false);
    }

    kanalKartlari.forEach(function(kKart) {
        var kod = kKart.getAttribute('data-ses-kanal') || '';
        var toggleBtn = kKart.querySelector('[data-kanal-toggle]');
        var slider = kKart.querySelector('[data-kanal-slider]');

        if (toggleBtn) {
            toggleBtn.addEventListener('click', function() {
                if (aktifKanallar[kod] && aktifKanallar[kod].acik) {
                    kanaliKapat(kod, true);
                } else {
                    if (mikserDurum.kanallar[kod] && mikserDurum.kanallar[kod].ses <= 0) {
                        mikserDurum.kanallar[kod].ses = VARSAYILAN_KANALLAR[kod].ses;
                    }
                    kanaliAc(kod, true);
                }
            });
        }

        if (slider) {
            slider.addEventListener('input', function() {
                var yuzde = Math.max(0, Math.min(100, Number(slider.value || 0)));
                if (mikserDurum.kanallar[kod]) {
                    mikserDurum.kanallar[kod].ses = yuzde;
                }
                var yuzdeEl = kKart.querySelector('[data-kanal-yuzde]');
                if (yuzdeEl) yuzdeEl.textContent = '%' + yuzde;

                if (yuzde <= 0) {
                    if (aktifKanallar[kod] && aktifKanallar[kod].acik) {
                        kanaliKapat(kod, true);
                    } else {
                        mikserDurumuKaydet();
                        mikserArayuzunuSenkronla();
                    }
                    return;
                }

                if (aktifKanallar[kod] && aktifKanallar[kod].acik && audioCtx) {
                    var simdi = audioCtx.currentTime;
                    var gain = aktifKanallar[kod].kazanc.gain;
                    gain.cancelScheduledValues(simdi);
                    gain.setValueAtTime(Math.max(0.0001, gain.value || 0.0001), simdi);
                    gain.linearRampToValueAtTime(kanalKazanciHesapla(yuzde), simdi + 0.08);
                    mikserDurumuKaydet();
                } else {
                    kanaliAc(kod, true);
                }
            });
        }
    });

    if (sesSlider) {
        sesSlider.addEventListener('input', function() {
            var yuzde = Math.max(0, Math.min(100, Number(sesSlider.value || 0)));
            mikserDurum.master = yuzde;
            sesSeviyesi = yuzde / 100;
            if (sesDegerEl) sesDegerEl.textContent = '%' + yuzde;
            if (audioCtx && masterGain) {
                var simdi = audioCtx.currentTime;
                masterGain.gain.cancelScheduledValues(simdi);
                masterGain.gain.setValueAtTime(Math.max(0.0001, masterGain.gain.value || 0.0001), simdi);
                masterGain.gain.linearRampToValueAtTime(hedefSesKazanciHesapla(sesSeviyesi), simdi + 0.1);
            }
            mikserDurumuKaydet();
        });
    }

    if (tumunuSusturBtn) {
        tumunuSusturBtn.addEventListener('click', function() {
            tumKanallariSustur(true);
        });
    }

    if (sonMiksBtn) {
        sonMiksBtn.addEventListener('click', function() {
            Object.keys(mikserDurum.kanallar).forEach(function(kod) {
                if (mikserDurum.kanallar[kod].aktif && mikserDurum.kanallar[kod].ses > 0) {
                    kanaliAc(kod, true);
                }
            });
        });
    }

    sesSeviyesi = mikserDurum.master / 100;
    mikserArayuzunuSenkronla();

    // ---- 4) SÜRE SEÇİCİ (YALNIZCA GELİŞTİRİCİ MODUNDA) ----
    sureButonlari.forEach(function(btn) {
        btn.addEventListener('click', function() {
            if (aktifMi) return;
            var sure = Number(btn.getAttribute('data-sure-sec') || varsayilanSure);
            if (sure <= 0) return;
            seciliSure = sure;
            sureButonlari.forEach(function(diger) {
                diger.classList.toggle('aktif', diger === btn);
            });
            if (sayacEl) sayacEl.textContent = sureFormatla(seciliSure);
            halkaGuncelle(seciliSure, seciliSure);
        });
    });

    // ---- 5) AJAX İSTEK SARMALAYICI ----
    function pomodoroIstek(parametreler, kilitEl) {
        var fd = new FormData();
        Object.keys(parametreler).forEach(function(anahtar) {
            fd.append(anahtar, parametreler[anahtar]);
        });
        if (typeof window.ajaxIstekGonder === 'function') {
            return window.ajaxIstekGonder(fd, kilitEl);
        }
        if (window.QB_CSRF_TOKEN) {
            fd.append('csrf_token', window.QB_CSRF_TOKEN);
        }
        return fetch('ajax.php', {
            method: 'POST',
            body: fd,
            headers: { 'X-Requested-With': 'XMLHttpRequest' }
        }).then(function(r) {
            return r.json();
        }).catch(function() {
            return null;
        });
    }

    function limitSeridiniGuncelle(ozet) {
        if (!limitBilgi || !ozet) return;
        var bugun = Number(ozet.pomodoro_bugun || 0);
        var limit = Number(ozet.pomodoro_limit || 4);
        limitBilgi.hidden = bugun < limit;
    }

    // ---- 6) SIKI KİLİT AKIŞI: BAŞLAT / TAMAMLA / İPTAL / VISIBILITY ----
    function oturumuBaslat() {
        if (aktifMi || tamamlaniyor) return;

        if (iptalKutusu) iptalKutusu.hidden = true;
        if (gorevBitisKutu) gorevBitisKutu.hidden = true;
        if (kapanisForm) kapanisForm.hidden = true;
        sonTamamlananGorevId = '';
        var etiket = etiketInput ? etiketInput.value.trim() : '';
        var gorevId = gorevSelect ? gorevSelect.value : '';

        pomodoroIstek({
            islem: 'pomodoro_baslat',
            sure: String(seciliSure),
            etiket: etiket,
            gorev_id: gorevId
        }, baslatBtn).then(function(data) {
            if (!data || !data.basarili) return;

            if (typeof window.qbBilgiPopoverKapat === 'function') {
                window.qbBilgiPopoverKapat();
            }

            aktifMi = true;
            tamamlaniyor = false;
            bitisMs = Date.now() + (seciliSure * 1000);

            if (aktifKonuEl) {
                var konuMetni = '';
                if (gorevSelect && gorevSelect.value !== '') {
                    var seciliOpt = gorevSelect.options[gorevSelect.selectedIndex];
                    if (seciliOpt) {
                        konuMetni = seciliOpt.textContent.replace(/\s*\(\d+\s*dk\s*odak\)$/, '').trim();
                    }
                }
                if (!konuMetni && etiket) {
                    konuMetni = etiket;
                }
                if (konuMetni) {
                    aktifKonuEl.textContent = konuMetni;
                    aktifKonuEl.hidden = false;
                } else {
                    aktifKonuEl.textContent = '';
                    aktifKonuEl.hidden = true;
                }
            }

            kart.classList.add('pomo-aktif');
            if (baslatAlan) baslatAlan.hidden = true;
            if (aktifAlan) aktifAlan.hidden = false;
            if (etiketInput) etiketInput.disabled = true;
            if (gorevSelect) gorevSelect.disabled = true;
            ozelSelectKapat();
            ozelSelectDurumuGuncelle();
            sureButonlari.forEach(function(btn) {
                btn.disabled = true;
            });

            if (altDurumEl) {
                altDurumEl.textContent = data.odullu_mu
                    ? 'Odaklanılıyor'
                    : 'Odaklanılıyor (Günlük Ödül Sınırı Doldu)';
            }

            ekranKilidiAc();
            if (sayacEl) sayacEl.textContent = sureFormatla(seciliSure);
            halkaGuncelle(seciliSure, seciliSure);

            sayacTimer = setInterval(function() {
                if (!aktifMi) return;
                var kalanMs = bitisMs - Date.now();
                if (kalanMs <= 0) {
                    oturumuTamamla();
                    return;
                }
                var kalanSn = Math.ceil(kalanMs / 1000);
                if (sayacEl) sayacEl.textContent = sureFormatla(kalanSn);
                halkaGuncelle(kalanMs / 1000, seciliSure);
            }, 200);
        });
    }

    function oturumuTamamla() {
        if (!aktifMi || tamamlaniyor) return;
        aktifMi = false;
        tamamlaniyor = true;

        if (sayacTimer) {
            clearInterval(sayacTimer);
            sayacTimer = null;
        }
        if (sayacEl) sayacEl.textContent = '00:00';
        halkaGuncelle(0, seciliSure);
        odakSesiniDurdur();
        ekranKilidiBirak();

        if (altDurumEl) altDurumEl.textContent = 'Doğrulanıyor...';

        pomodoroIstek({
            islem: 'pomodoro_tamamla'
        }).then(function(data) {
            if (data && data.ozet) {
                limitSeridiniGuncelle(data.ozet);
            }
            if (data && data.basarili && data.gorev_id && data.odak_dakika && gorevSelect) {
                var seciliOpt = optionBulByDeger(gorevSelect, data.gorev_id);
                if (seciliOpt) {
                    seciliOpt.textContent = seciliOpt.textContent.replace(/\s*\(\d+\s*dk\s*odak\)$/, '') + ' (' + data.odak_dakika + ' dk odak)';
                    ozelSelectSenkronla();
                }
            }
            if (data && data.basarili && data.gorev_id && data.gorev_tamamlanabilir && gorevBitisKutu) {
                sonTamamlananGorevId = data.gorev_id;
                if (bitisGorevAdi) bitisGorevAdi.textContent = data.gorev_baslik || '';
                gorevBitisKutu.hidden = false;
            }
            if (data && data.basarili && kapanisForm && data.ozet && data.ozet.kapanis_notu_aktif) {
                if (kapanisBaslik) kapanisBaslik.value = data.etkin_baslik || 'Pomodoro Oturumu';
                if (kapanisInput) kapanisInput.value = '';
                kapanisForm.hidden = false;
            }
            arayuzuSifirla(data && data.basarili ? 'Oturum Tamamlandı!' : 'Odaklanmaya Hazır');
        });
    }

    function oturumuIptalEt(sebep) {
        if (!aktifMi || tamamlaniyor) return;
        aktifMi = false;

        if (sayacTimer) {
            clearInterval(sayacTimer);
            sayacTimer = null;
        }
        odakSesiniDurdur();
        ekranKilidiBirak();

        var sebepKodu = (sebep === 'sekme_degisti') ? 'sekme_degisti' : 'kullanici';

        if (iptalKutusu) {
            iptalKutusu.hidden = true;
        }

        arayuzuSifirla(sebepKodu === 'sekme_degisti' ? 'Ekrandan Ayrılma — İptal Edildi' : 'Oturum İptal Edildi');

        pomodoroIstek({
            islem: 'pomodoro_iptal',
            sebep: sebepKodu
        }, sebepKodu === 'kullanici' ? iptalBtn : null);
    }

    if (baslatBtn) {
        baslatBtn.addEventListener('click', oturumuBaslat);
    }
    if (gorevTamamlaBtn) {
        gorevTamamlaBtn.addEventListener('click', function() {
            if (!sonTamamlananGorevId) return;
            var hedefId = sonTamamlananGorevId;
            pomodoroIstek({
                islem: 'gorev_tamamla',
                gorev_id: hedefId
            }, gorevTamamlaBtn).then(function(data) {
                if (!data || !data.basarili) return;
                if (gorevBitisKutu) gorevBitisKutu.hidden = true;
                sonTamamlananGorevId = '';
                if (gorevSelect) {
                    var opt = optionBulByDeger(gorevSelect, hedefId);
                    if (opt) opt.remove();
                    gorevSelect.value = '';
                    ozelSelectSenkronla();
                }
            });
        });
    }
    if (gorevDevamBtn) {
        gorevDevamBtn.addEventListener('click', function() {
            if (gorevBitisKutu) gorevBitisKutu.hidden = true;
            sonTamamlananGorevId = '';
        });
    }
    if (iptalBtn) {
        iptalBtn.addEventListener('click', function() {
            oturumuIptalEt('kullanici');
        });
    }

    document.addEventListener('visibilitychange', function() {
        if (aktifMi && document.hidden === true) {
            oturumuIptalEt('sekme_degisti');
        }
    });

    window.addEventListener('pagehide', function() {
        if (!aktifMi) return;
        aktifMi = false;
        if (sayacTimer) {
            clearInterval(sayacTimer);
            sayacTimer = null;
        }
        odakSesiniDurdur();
        ekranKilidiBirak();

        if (navigator.sendBeacon) {
            var fd = new FormData();
            fd.append('islem', 'pomodoro_iptal');
            fd.append('sebep', 'sekme_degisti');
            if (window.QB_CSRF_TOKEN) {
                fd.append('csrf_token', window.QB_CSRF_TOKEN);
            }
            navigator.sendBeacon('ajax.php', fd);
        }
    });
})();
