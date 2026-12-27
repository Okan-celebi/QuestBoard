// ============================================================
// assets/app.js — QuestBoard AJAX Motoru, Canlı Sayaçlar & Toast
// ============================================================
(function() {
    'use strict';

    // ---- 1) TOAST BİLDİRİM SİSTEMİ ----
    function toastAlaniGetir() {
        var alan = document.getElementById('qbToastAlan');
        if (!alan) {
            alan = document.createElement('div');
            alan.id = 'qbToastAlan';
            alan.className = 'qb-toast-alan';
            alan.setAttribute('aria-live', 'polite');
            document.body.appendChild(alan);
        }
        return alan;
    }

    function toastGoster(mesaj, tur) {
        if (!mesaj) return;
        var izinliTurler = ['basari', 'bilgi', 'hata'];
        var sinifTur = izinliTurler.indexOf(tur) !== -1 ? tur : 'bilgi';

        var alan = toastAlaniGetir();
        var toast = document.createElement('div');
        toast.className = 'qb-toast qb-toast-' + sinifTur;
        toast.textContent = String(mesaj);
        toast.title = 'Kapatmak için tıkla';

        var kaldirildi = false;
        function kapat() {
            if (kaldirildi) return;
            kaldirildi = true;
            toast.classList.add('qb-toast-cikis');
            setTimeout(function() {
                if (toast.parentNode) {
                    toast.parentNode.removeChild(toast);
                }
            }, 240);
        }

        toast.addEventListener('click', kapat);
        alan.appendChild(toast);
        setTimeout(kapat, 3500);
    }

    window.toastGoster = toastGoster;

    function odaklaKaydirmadan(el) {
        if (!el || typeof el.focus !== 'function') return;
        try {
            el.focus({ preventScroll: true });
        } catch (err) {
            el.focus();
        }
    }

    function tetikleyiciGorunurMu(tetik) {
        if (!tetik || !document.body.contains(tetik)) return false;
        var rect = tetik.getBoundingClientRect();
        if (rect.width === 0 && rect.height === 0) return false;
        if (rect.bottom < 8 || rect.top > window.innerHeight - 8 || rect.right < 8 || rect.left > window.innerWidth - 8) {
            return false;
        }
        var kayanKapsayici = tetik.closest ? tetik.closest('.rutin-modal-govde, .qb-modal-kutu') : null;
        if (kayanKapsayici) {
            var kRect = kayanKapsayici.getBoundingClientRect();
            if (rect.bottom < kRect.top + 4 || rect.top > kRect.bottom - 4) {
                return false;
            }
        }
        return true;
    }

    // ---- 2) CANLI SAYAÇ GÜNCELLEYİCİ ----
    function sayacDegeriniYaz(el, yeniDeger) {
        var metin = String(yeniDeger);
        if (el.textContent.trim() === metin) return;
        el.textContent = metin;
        el.classList.remove('stat-pop');
        void el.offsetWidth; // reflow for re-triggering animation
        el.classList.add('stat-pop');
    }

    function magazaButonlariniGuncelle(ozet) {
        var elmas = Number(ozet.elmas || 0);
        var canlar = Number(ozet.canlar || 0);
        var kalkan = Number(ozet.dondurma_hakki || 0);
        var usta = Boolean(ozet.usta_unvani);

        // 1. Kalkan (50 💎, max 5)
        var kalkanKart = document.querySelector('[data-magaza-kart="kalkan"]');
        if (kalkanKart) {
            var kBtn = kalkanKart.querySelector('button[type="submit"]');
            if (kBtn) {
                if (kalkan >= 5) {
                    kBtn.disabled = true;
                    kBtn.className = 'buton buton-ikincil';
                    kBtn.style.width = '100%';
                    kBtn.textContent = 'Maksimumda (5/5)';
                } else if (elmas < 50) {
                    kBtn.disabled = true;
                    kBtn.className = 'buton buton-ikincil';
                    kBtn.style.width = '100%';
                    kBtn.textContent = 'Yetersiz Elmas (50 💎)';
                } else {
                    kBtn.disabled = false;
                    kBtn.className = 'buton buton-tamamla';
                    kBtn.style.width = '';
                    kBtn.textContent = 'Satın Al (50 💎)';
                }
            }
        }

        // 2. Can Yenileme (40 💎, max 5)
        var canKart = document.querySelector('[data-magaza-kart="can"]');
        if (canKart) {
            var cBtn = canKart.querySelector('button[type="submit"]');
            if (cBtn) {
                if (canlar >= 5) {
                    cBtn.disabled = true;
                    cBtn.className = 'buton buton-ikincil';
                    cBtn.style.width = '100%';
                    cBtn.textContent = 'Canlar Dolu (5/5)';
                } else if (elmas < 40) {
                    cBtn.disabled = true;
                    cBtn.className = 'buton buton-ikincil';
                    cBtn.style.width = '100%';
                    cBtn.textContent = 'Yetersiz Elmas (40 💎)';
                } else {
                    cBtn.disabled = false;
                    cBtn.className = 'buton buton-birincil';
                    cBtn.style.width = '100%';
                    cBtn.textContent = 'Yenile (40 💎)';
                }
            }
        }

        // 3. Çifte Puan İksiri (80 💎)
        var boostKart = document.querySelector('[data-magaza-kart="xp_boost"]');
        if (boostKart) {
            var bBtn = boostKart.querySelector('button[type="submit"]');
            if (bBtn) {
                if (elmas < 80) {
                    bBtn.disabled = true;
                    bBtn.className = 'buton buton-ikincil';
                    bBtn.style.width = '100%';
                    bBtn.textContent = 'Yetersiz Elmas (80 💎)';
                } else {
                    bBtn.disabled = false;
                    bBtn.className = 'buton buton-tamamla';
                    bBtn.style.width = '';
                    bBtn.textContent = 'Satın Al (80 💎)';
                }
            }
        }

        // 4. Usta Çerçevesi & Unvanı (150 💎)
        var ustaKart = document.querySelector('[data-magaza-kart="usta_unvani"]');
        if (ustaKart) {
            var durumEl = ustaKart.querySelector('[data-usta-durum]');
            var uForm = ustaKart.querySelector('form[data-ajax="magaza-al"]');
            if (usta) {
                ustaKart.classList.add('rutin-kart-tamamlandi');
                var dugme = ustaKart.querySelector('.duo-cember-dugme');
                if (dugme) dugme.classList.add('duo-dugme-tamam');
                if (durumEl) durumEl.textContent = 'Sahipsin ✓';
                if (uForm && !uForm.querySelector('.rutin-tamamlandi-etiket')) {
                    var uBtn = uForm.querySelector('button[type="submit"]');
                    if (uBtn) uBtn.remove();
                    var etiket = document.createElement('div');
                    etiket.className = 'rutin-tamamlandi-etiket';
                    etiket.textContent = 'Sahipsin ✓';
                    uForm.appendChild(etiket);
                }
            } else if (uForm) {
                var btn = uForm.querySelector('button[type="submit"]');
                if (btn) {
                    if (elmas < 150) {
                        btn.disabled = true;
                        btn.className = 'buton buton-ikincil';
                        btn.style.width = '100%';
                        btn.textContent = 'Yetersiz Elmas (150 💎)';
                    } else {
                        btn.disabled = false;
                        btn.className = 'buton buton-birincil';
                        btn.style.width = '100%';
                        btn.textContent = 'Satın Al (150 💎)';
                    }
                }
            }
        }

        // 5. Kişisel Ödüllerim
        document.querySelectorAll('[data-kisisel-odul-kart]').forEach(function(kKart) {
            var fiyat = Number(kKart.getAttribute('data-odul-fiyat') || 0);
            var kBtn = kKart.querySelector('form[data-ajax="kisisel-odul-al"] button[type="submit"]');
            if (!kBtn || fiyat <= 0) return;
            if (elmas < fiyat) {
                kBtn.disabled = true;
                kBtn.className = 'buton buton-ikincil';
                kBtn.style.width = '100%';
                kBtn.textContent = 'Yetersiz (' + fiyat + ' 💎)';
            } else {
                kBtn.disabled = false;
                kBtn.className = 'buton buton-tamamla';
                kBtn.style.width = '100%';
                kBtn.textContent = fiyat + ' 💎 Al';
            }
        });

        // 6. Odak Jetonu & Sürpriz Sandık
        var jeton = Number(ozet.odak_jetonu || 0);
        var jBozdurBtn = document.getElementById('jetonBozdurBtn');
        if (jBozdurBtn) {
            jBozdurBtn.disabled = jeton < 1;
            jBozdurBtn.className = 'buton ' + (jeton >= 1 ? 'buton-tamamla' : 'buton-ikincil');
        }
        var sJetonBtn = document.getElementById('sandikJetonBtn');
        if (sJetonBtn) {
            sJetonBtn.disabled = jeton < 3;
            sJetonBtn.className = 'buton ' + (jeton >= 3 ? 'buton-birincil' : 'buton-ikincil');
        }
        var sElmasBtn = document.getElementById('sandikElmasBtn');
        if (sElmasBtn) {
            sElmasBtn.disabled = elmas < 100;
            sElmasBtn.className = 'buton ' + (elmas >= 100 ? 'buton-birincil' : 'buton-ikincil');
        }
    }

    function globalSayaclariGuncelle(ozet) {
        if (!ozet) return;

        var gIst = ozet.gorev_istatistik || {};
        var rIst = ozet.rutin_istatistik || {};

        var harita = {
            elmas:                 ozet.elmas,
            canlar:                ozet.canlar,
            kalkan:                ozet.dondurma_hakki,
            boost:                 ozet.xp_boost_kalan,
            envanter_iksir_2x:     ozet.envanter_iksir_2x,
            haftalik_puan:         ozet.haftalik_puan,
            seri:                  ozet.en_yuksek_seri,
            rekor_seri:            ozet.rekor_seri,
            lig_sira:              ozet.lig_sira,
            gorev_toplam:          gIst.toplam,
            gorev_tamamlanan:      gIst.tamamlanan,
            gorev_bekleyen:        gIst.bekleyen,
            gorev_devam:           gIst.devam_eden,
            gorev_bugun:           gIst.bugun_tamamlanan,
            gorev_aktif_bekleyen:  gIst.aktif_bekleyen,
            rutin_toplam:          rIst.toplam,
            rutin_bugun:           rIst.bugun_biten,
            rutin_bekleyen:        rIst.bekleyen,
            rutin_yuzde_metin:     rIst.gunluk_yuzde !== undefined ? ('%' + rIst.gunluk_yuzde) : undefined,
            pomodoro_bugun:        ozet.pomodoro_bugun,
            pomodoro_odullu_bugun: ozet.pomodoro_odullu_bugun,
            gorev_odullu_bugun:    ozet.gorev_odullu_bugun,
            rutin_odullu_bugun:    ozet.rutin_odullu_bugun,
            odak_jetonu:           ozet.odak_jetonu,
            birakma_toplam:        ozet.birakma_toplam
        };

        document.querySelectorAll('[data-stat]').forEach(function(el) {
            var anahtar = el.getAttribute('data-stat');
            if (harita[anahtar] !== undefined) {
                sayacDegeriniYaz(el, harita[anahtar]);
            }
        });

        // Marka tacı (👑) görünürlüğü
        document.querySelectorAll('[data-usta-tac]').forEach(function(tac) {
            tac.hidden = !ozet.usta_unvani;
        });

        // Sağ panel lig bölge etiketi
        document.querySelectorAll('[data-stat-lig-bolge]').forEach(function(bolgeEl) {
            bolgeEl.classList.remove('durum-terfi', 'durum-dusme', 'durum-guvenli');
            if (ozet.lig_bolge === 'yukselme') {
                bolgeEl.classList.add('durum-terfi');
                bolgeEl.textContent = 'Terfi Bölgesi';
            } else if (ozet.lig_bolge === 'dusme') {
                bolgeEl.classList.add('durum-dusme');
                bolgeEl.textContent = 'Düşme Hattı';
            } else {
                bolgeEl.classList.add('durum-guvenli');
                bolgeEl.textContent = 'Güvenli Bölge';
            }
        });

        // Günlük ilerleme barları (rutinler.php + sağ panel)
        if (rIst.gunluk_yuzde !== undefined) {
            document.querySelectorAll('[data-stat-bar="rutin_yuzde"]').forEach(function(bar) {
                bar.style.width = rIst.gunluk_yuzde + '%';
                if (bar.classList.contains('rutin-ince-dolgu')) {
                    return;
                }
                if (bar.closest('.sag-kart')) {
                    bar.textContent = rIst.gunluk_yuzde > 15 ? ('%' + rIst.gunluk_yuzde) : '';
                } else {
                    bar.textContent = '%' + rIst.gunluk_yuzde;
                }
            });
        }

        if (document.querySelector('[data-magaza-kart]') || document.querySelector('[data-kisisel-odul-kart]') || document.querySelector('[data-surpriz-sandik-bolum]')) {
            magazaButonlariniGuncelle(ozet);
        }

        // Sağ panel Büyük Tarih Geri Sayım kapsülü
        var gsKapsul = document.getElementById('sagGeriSayimKapsul');
        if (gsKapsul && ozet.geri_sayim !== undefined) {
            var gs = ozet.geri_sayim;
            if (gs && gs.baslik && gs.etiket) {
                var gsBaslik = document.getElementById('sagGeriSayimBaslik');
                var gsEtiket = document.getElementById('sagGeriSayimEtiket');
                if (gsBaslik) gsBaslik.textContent = gs.baslik;
                if (gsEtiket) gsEtiket.textContent = gs.etiket;
                gsKapsul.classList.toggle('gerisayim-bugun', gs.durum === 'bugun');
                gsKapsul.hidden = false;
            } else {
                gsKapsul.hidden = true;
            }
        }

        if (Array.isArray(ozet.challenges)) {
            challengeAlanlariniGuncelle(ozet.challenges, ozet.challenge_bonus);
        }

        // Hazır challenge ödül noktası (navbar + mobil alt bar)
        if (ozet.hazir_challenge_sayisi !== undefined) {
            var hazirVar = Number(ozet.hazir_challenge_sayisi || 0) > 0;
            document.querySelectorAll('[data-challenge-bildirim]').forEach(function(nokta) {
                nokta.hidden = !hazirVar;
            });
        }

        // Profil sayfası boost & iksir butonu
        var profilBoost = document.getElementById('profilBoostDurum');
        if (profilBoost && ozet.xp_boost_kalan !== undefined) {
            profilBoost.hidden = Number(ozet.xp_boost_kalan || 0) <= 0;
        }
        var iksirBtn = document.getElementById('iksirAktiflestirBtn');
        if (iksirBtn && ozet.envanter_iksir_2x !== undefined) {
            var stok = Number(ozet.envanter_iksir_2x || 0);
            iksirBtn.disabled = stok <= 0;
            iksirBtn.className = 'buton ' + (stok > 0 ? 'buton-tamamla' : 'buton-ikincil');
        }

        // Alışkanlıklar "Bugünlük her şey tamam!" kutlama kartı
        var rutinBittiKart = document.getElementById('rutinTumuBittiKart');
        if (rutinBittiKart && rIst.toplam !== undefined && rIst.bekleyen !== undefined) {
            rutinBittiKart.hidden = !(Number(rIst.toplam) > 0 && Number(rIst.bekleyen) === 0);
        }

        var gorevLimitEl = document.getElementById('gorevLimitBilgi');
        if (gorevLimitEl && ozet.gorev_odullu_bugun !== undefined && ozet.gorev_odul_limit !== undefined) {
            gorevLimitEl.hidden = Number(ozet.gorev_odullu_bugun) < Number(ozet.gorev_odul_limit);
        }

        var rutinLimitEl = document.getElementById('rutinLimitBilgi');
        if (rutinLimitEl && ozet.rutin_odullu_bugun !== undefined && ozet.rutin_odul_limit !== undefined) {
            rutinLimitEl.hidden = Number(ozet.rutin_odullu_bugun) < Number(ozet.rutin_odul_limit);
        }
    }

    function challengeAlanlariniGuncelle(challenges, bonus) {
        challenges.forEach(function(ch) {
            var id = ch.id;
            var mevcut = Math.min(Number(ch.mevcut || 0), Number(ch.hedef || 1));
            var hedef = Number(ch.hedef || 1);
            var yuzde = Number(ch.yuzde || 0);
            var alindi = Boolean(ch.alindi);
            var alinabilir = Boolean(ch.alinabilir);
            var odul = Number(ch.odul_elmas || 0);

            // Sağ panel mini önizleme
            var mini = document.querySelector('[data-challenge-mini="' + id + '"]');
            if (mini) {
                var miniBar = mini.querySelector('[data-ch-mini-bar]');
                if (miniBar) miniBar.style.width = yuzde + '%';

                var miniAksiyon = mini.querySelector('[data-ch-mini-aksiyon]');
                if (miniAksiyon) {
                    miniAksiyon.innerHTML = '';
                    if (alindi) {
                        var span = document.createElement('span');
                        span.className = 'ch-mini-etiket ch-mini-alindi';
                        span.textContent = '✓ Alındı';
                        miniAksiyon.appendChild(span);
                    } else if (alinabilir) {
                        var form = document.createElement('form');
                        form.method = 'POST';
                        form.action = 'challenges.php';
                        form.className = 'ch-mini-form';
                        form.setAttribute('data-ajax', 'challenge-al');

                        var hid = document.createElement('input');
                        hid.type = 'hidden';
                        hid.name = 'challenge_id';
                        hid.value = id;

                        var btn = document.createElement('button');
                        btn.type = 'submit';
                        btn.name = 'odul_al';
                        btn.className = 'ch-mini-al-btn';
                        btn.textContent = 'Al (+' + odul + ' 💎)';

                        form.appendChild(hid);
                        form.appendChild(btn);
                        miniAksiyon.appendChild(form);
                    } else {
                        var sayac = document.createElement('span');
                        sayac.className = 'ch-mini-sayac';
                        sayac.textContent = mevcut + ' / ' + hedef;
                        miniAksiyon.appendChild(sayac);
                    }
                }
            }

            // challenges.php ana kartları
            var kart = document.querySelector('[data-challenge-kart="' + id + '"]');
            if (kart) {
                kart.classList.toggle('challenge-alindi', alindi);
                kart.classList.toggle('challenge-hazir', alinabilir);

                var ikonKutu = kart.querySelector('[data-ch-ikon]');
                if (ikonKutu) {
                    ikonKutu.textContent = alindi ? '✓' : '💎';
                }

                var bar = kart.querySelector('[data-ch-bar]');
                if (bar) bar.style.width = yuzde + '%';

                var metin = kart.querySelector('[data-ch-ilerleme-metin]');
                if (metin) metin.textContent = mevcut + ' / ' + hedef;

                var aksiyon = kart.querySelector('[data-ch-aksiyon]');
                if (aksiyon) {
                    aksiyon.innerHTML = '';
                    if (alindi) {
                        var ok = document.createElement('div');
                        ok.className = 'rutin-tamamlandi-etiket';
                        ok.textContent = '✓ Alındı';
                        aksiyon.appendChild(ok);
                    } else if (alinabilir) {
                        var cForm = document.createElement('form');
                        cForm.method = 'POST';
                        cForm.action = 'challenges.php';
                        cForm.setAttribute('data-ajax', 'challenge-al');

                        var cHid = document.createElement('input');
                        cHid.type = 'hidden';
                        cHid.name = 'challenge_id';
                        cHid.value = id;

                        var cBtn = document.createElement('button');
                        cBtn.type = 'submit';
                        cBtn.name = 'odul_al';
                        cBtn.className = 'buton buton-tamamla';
                        cBtn.textContent = 'Sandığı Aç (+' + odul + ' 💎)';

                        cForm.appendChild(cHid);
                        cForm.appendChild(cBtn);
                        aksiyon.appendChild(cForm);
                    } else {
                        var lockBtn = document.createElement('button');
                        lockBtn.type = 'button';
                        lockBtn.className = 'buton buton-ikincil';
                        lockBtn.disabled = true;
                        lockBtn.textContent = mevcut + ' / ' + hedef;
                        aksiyon.appendChild(lockBtn);
                    }
                }
            }
        });

        // 3/3 Günlük Büyük Sandık kartını güncelle
        var bonusKart = document.querySelector('[data-challenge-bonus-kart]');
        if (bonusKart && bonus) {
            var bTamam = Number(bonus.tamamlanan || 0);
            var bToplam = Math.max(1, Number(bonus.toplam || 3));
            var bAlindi = Boolean(bonus.alindi);
            var bAlinabilir = Boolean(bonus.alinabilir);
            var bOdul = Number(bonus.odul_elmas || 40);

            bonusKart.classList.toggle('challenge-alindi', bAlindi);
            bonusKart.classList.toggle('challenge-hazir', bAlinabilir);

            var bIkon = bonusKart.querySelector('[data-bonus-ikon]');
            if (bIkon) bIkon.textContent = bAlindi ? '✓' : '💎';

            var bBar = bonusKart.querySelector('[data-bonus-bar]');
            if (bBar) bBar.style.width = Math.min(100, Math.round((bTamam / bToplam) * 100)) + '%';

            var bMetin = bonusKart.querySelector('[data-bonus-metin]');
            if (bMetin) bMetin.textContent = bTamam + ' / ' + bToplam + ' Görev';

            var bAksiyon = bonusKart.querySelector('[data-bonus-aksiyon]');
            if (bAksiyon) {
                bAksiyon.innerHTML = '';
                if (bAlindi) {
                    var okEl = document.createElement('div');
                    okEl.className = 'rutin-tamamlandi-etiket';
                    okEl.textContent = '✓ Alındı';
                    bAksiyon.appendChild(okEl);
                } else if (bAlinabilir) {
                    var bForm = document.createElement('form');
                    bForm.method = 'POST';
                    bForm.action = 'challenges.php';
                    bForm.setAttribute('data-ajax', 'challenge-bonus-al');

                    var bBtn = document.createElement('button');
                    bBtn.type = 'submit';
                    bBtn.name = 'bonus_al';
                    bBtn.className = 'buton buton-tamamla';
                    bBtn.textContent = 'Sandığı Aç (+' + bOdul + ' 💎)';

                    bForm.appendChild(bBtn);
                    bAksiyon.appendChild(bForm);
                } else {
                    var bLock = document.createElement('button');
                    bLock.type = 'button';
                    bLock.className = 'buton buton-ikincil';
                    bLock.disabled = true;
                    bLock.textContent = bTamam + ' / ' + bToplam;
                    bAksiyon.appendChild(bLock);
                }
            }
        }
    }

    window.globalSayaclariGuncelle = globalSayaclariGuncelle;

    // ---- 3) UÇAN ÖDÜL EFEKTİ, GÖRSEL SIKIŞTIRMA & ORTAK AJAX YARDIMCISI ----
    function ucanOdulGoster(etiket, hedefEleman) {
        if (!etiket) return;
        var sol = window.innerWidth / 2;
        var ust = Math.max(80, window.innerHeight * 0.25);

        if (hedefEleman && typeof hedefEleman.getBoundingClientRect === 'function' && document.body.contains(hedefEleman)) {
            var rect = hedefEleman.getBoundingClientRect();
            if (rect.width > 0 || rect.height > 0) {
                sol = rect.left + (rect.width / 2);
                ust = Math.max(40, rect.top - 6);
            }
        }

        var el = document.createElement('div');
        el.className = 'qb-ucan-odul';
        el.textContent = String(etiket);
        el.style.left = sol + 'px';
        el.style.top = ust + 'px';
        document.body.appendChild(el);

        setTimeout(function() {
            if (el.parentNode) {
                el.parentNode.removeChild(el);
            }
        }, 950);
    }

    function gorseliSikistir(dosya, maksGenislik, kalite) {
        return new Promise(function(resolve) {
            if (!dosya || !dosya.type || dosya.type.indexOf('image/') !== 0) {
                resolve(dosya);
                return;
            }
            var nesneUrl = URL.createObjectURL(dosya);
            var img = new Image();
            img.onload = function() {
                URL.revokeObjectURL(nesneUrl);
                var w = img.naturalWidth || img.width;
                var h = img.naturalHeight || img.height;
                if (!w || !h) {
                    resolve(dosya);
                    return;
                }
                if (w > maksGenislik) {
                    h = Math.round((h * maksGenislik) / w);
                    w = maksGenislik;
                }
                var canvas = document.createElement('canvas');
                canvas.width = w;
                canvas.height = h;
                var ctx = canvas.getContext('2d');
                if (!ctx) {
                    resolve(dosya);
                    return;
                }
                ctx.drawImage(img, 0, 0, w, h);

                var hedefMime = (dosya.type === 'image/webp') ? 'image/webp' : 'image/jpeg';
                var uzanti = (hedefMime === 'image/webp') ? 'webp' : 'jpg';
                canvas.toBlob(function(blob) {
                    if (!blob) {
                        resolve(dosya);
                        return;
                    }
                    var temizAd = (dosya.name || 'kanit').replace(/\.[^.]+$/, '') + '.' + uzanti;
                    try {
                        resolve(new File([blob], temizAd, { type: hedefMime }));
                    } catch (err) {
                        blob.name = temizAd;
                        resolve(blob);
                    }
                }, hedefMime, kalite);
            };
            img.onerror = function() {
                URL.revokeObjectURL(nesneUrl);
                resolve(dosya);
            };
            img.src = nesneUrl;
        });
    }

    function ajaxIstekGonder(formData, kilitElemani) {
        var ucuzKonum = kilitElemani || document.activeElement;

        if (kilitElemani) {
            if (kilitElemani.dataset.islemde === '1') {
                return Promise.resolve(null);
            }
            kilitElemani.dataset.islemde = '1';
            kilitElemani.disabled = true;
            kilitElemani.classList.add('islem-bekliyor');
        }

        if (window.QB_CSRF_TOKEN && formData && typeof formData.append === 'function') {
            if (typeof formData.has !== 'function' || !formData.has('csrf_token')) {
                formData.append('csrf_token', window.QB_CSRF_TOKEN);
            }
        }

        return fetch('ajax.php', {
            method: 'POST',
            body: formData,
            headers: { 'X-Requested-With': 'XMLHttpRequest' }
        })
        .then(function(res) {
            return res.json();
        })
        .then(function(data) {
            if (data && data.ses && typeof window.calDuoSesi === 'function') {
                window.calDuoSesi(data.ses);
            }
            if (data && data.basarili && data.odul_etiket) {
                ucanOdulGoster(data.odul_etiket, ucuzKonum);
            }
            if (data && data.basarili && (data.ses || data.odul_etiket || data.odul_verildi)) {
                if (navigator.vibrate) {
                    try { navigator.vibrate(20); } catch (err) {}
                }
            }
            if (data && data.mesaj) {
                toastGoster(data.mesaj, data.mesaj_tur || (data.basarili ? 'basari' : 'hata'));
            }
            if (data && data.ozet) {
                globalSayaclariGuncelle(data.ozet);
            }
            return data;
        })
        .catch(function() {
            toastGoster('Sunucu ile iletişim kurulamadı. Lütfen tekrar dene.', 'hata');
            return null;
        })
        .finally(function() {
            if (kilitElemani && document.body.contains(kilitElemani)) {
                delete kilitElemani.dataset.islemde;
                kilitElemani.classList.remove('islem-bekliyor');
                var kisiselAlBtn = kilitElemani.form && kilitElemani.form.getAttribute('data-ajax') === 'kisisel-odul-al';
                if (!kilitElemani.closest('[data-magaza-kart]') && !kilitElemani.closest('[data-surpriz-sandik-bolum]') && !kisiselAlBtn && kilitElemani.id !== 'iksirAktiflestirBtn') {
                    kilitElemani.disabled = false;
                }
            }
        });
    }

    window.ajaxIstekGonder = ajaxIstekGonder;

    // ---- 4) GÖREV & RUTİN KARTI YARDIMCILARI ----
    function gorevBosMesajiGuncelle() {
        var aktifListe = document.getElementById('aktifGorevListe');
        var tamamListe = document.getElementById('tamamlananGorevListe');
        var katlama = document.getElementById('tamamlananKatlama');
        var katlamaSayi = document.getElementById('tamamlananKatlamaSayi');
        var anaListe = document.querySelector('.gorev-listesi');
        var aktifFiltre = anaListe ? anaListe.getAttribute('data-aktif-filtre') : 'tumu';

        if (tamamListe && katlama && katlamaSayi) {
            var tamamKartlar = tamamListe.querySelectorAll('.gorev-kart');
            var adet = tamamKartlar.length;
            katlamaSayi.textContent = String(adet);
            katlama.hidden = (adet === 0);
        }

        if (!aktifListe) return;

        var mevcutKartlar = aktifListe.querySelectorAll('.gorev-kart');
        var eskiBos = aktifListe.querySelector('.bos-durum-mini');

        if (mevcutKartlar.length > 0) {
            if (eskiBos) eskiBos.remove();
            return;
        }

        if (eskiBos) return;

        var tamamVar = tamamListe && tamamListe.querySelectorAll('.gorev-kart').length > 0;
        var bos = document.createElement('div');
        bos.className = 'bos-durum-mini' + (tamamVar ? ' bos-durum-tamam' : '');
        if (aktifFiltre === 'tamamlanan') {
            bos.innerHTML =
                '<div class="bos-durum-mini-metin"><strong>Henüz tamamlanan görev yok.</strong><span>İlk görevini tamamladığında burada görünecek!</span></div>';
        } else if (tamamVar) {
            bos.innerHTML =
                '<div class="bos-durum-mini-metin"><strong>Bugünlük her şey tamam!</strong><span>Tüm bekleyen görevlerini bitirdin, harika gidiyorsun.</span></div>';
        } else {
            bos.innerHTML =
                '<div class="bos-durum-mini-metin"><strong>Aktif görev listen tertemiz!</strong><span>Yukarıdaki hızlı ekle kutusundan hemen yeni bir hedef ekle.</span></div>';
        }
        aktifListe.appendChild(bos);
    }

    function rutinBosMesajiKontrolEt() {
        var liste = document.getElementById('rutinSatirListe');
        if (!liste) return;
        liste.querySelectorAll('[data-vakit-grup]').forEach(function(grup) {
            var bosMu = !grup.querySelector('[data-rutin-kart]');
            grup.hidden = bosMu;
        });
        if (liste.querySelector('[data-rutin-kart]')) return;
        if (liste.querySelector('.bos-durum-mini')) return;

        var bosHtml =
            '<div class="bos-durum-mini">' +
                '<div class="bos-durum-mini-metin">' +
                    '<strong>Henüz alışkanlık yok!</strong>' +
                    '<span>Küçük bir günlük hedef ekleyerek ilk serini başlat.</span>' +
                '</div>' +
                '<button type="button" class="buton buton-birincil" data-rutin-modal-ac data-modal-varsayilan-tur="iyi">+ Alışkanlık Ekle</button>' +
            '</div>';
        if (liste.getAttribute('data-vakit-gruplama') === '1') {
            liste.insertAdjacentHTML('afterbegin', bosHtml);
        } else {
            liste.innerHTML = bosHtml;
        }
    }

    function birakmaBosMesajiKontrolEt() {
        var liste = document.getElementById('birakmaSayacListe');
        if (!liste) return;
        if (liste.querySelector('[data-birakma-kart]')) return;
        if (liste.querySelector('.bos-durum-mini')) return;
        liste.innerHTML =
            '<div class="bos-durum-mini">' +
                '<div class="bos-durum-mini-metin">' +
                    '<strong>Henüz bırakma sayacı yok!</strong>' +
                    '<span>Uzak durmak istediğin bir alışkanlık ekleyerek temiz gün sayacını başlat.</span>' +
                '</div>' +
                '<button type="button" class="buton buton-birincil" data-rutin-modal-ac data-modal-varsayilan-tur="birakma">+ Sayaç Ekle</button>' +
            '</div>';
    }

    function gorevKapanisNotunuGoster(baslik, ozet) {
        var form = document.getElementById('gorevKapanisNotuForm');
        if (!form) return;
        var aktif = ozet && ozet.kapanis_notu_aktif !== undefined
            ? Boolean(ozet.kapanis_notu_aktif)
            : (form.getAttribute('data-kapanis-aktif') === '1');
        if (!aktif) return;
        var baslikInput = document.getElementById('gorevKapanisBaslik');
        var notInput = document.getElementById('gorevKapanisInput');
        if (baslikInput) baslikInput.value = baslik || 'Ana Hedef';
        if (notInput) notInput.value = '';
        form.hidden = false;
    }

    function matrisGorunumunuYenile() {
        var matris = document.getElementById('eisenhowerMatris');
        var aktifListe = document.getElementById('aktifGorevListe');
        if (!matris || !aktifListe) return;

        var bugunStr = matris.getAttribute('data-efektif-bugun') || tarihYmdFormat(new Date());
        var bugunDt = tarihYmdParse(bugunStr) || new Date();
        var ikiGunSonra = tarihYmdFormat(new Date(bugunDt.getFullYear(), bugunDt.getMonth(), bugunDt.getDate() + 2));

        var kutular = {
            acil_onemli: [],
            onemli: [],
            acil: [],
            beklet: []
        };

        aktifListe.querySelectorAll('[data-gorev-kart]:not(.gorev-kart-tamamlandi)').forEach(function(kart) {
            var id = kart.getAttribute('data-gorev-kart') || '';
            var baslik = kart.getAttribute('data-gorev-baslik') || '';
            var oncelik = kart.getAttribute('data-gorev-oncelik') || 'Orta';
            var tarih = kart.getAttribute('data-gorev-tarih') || '';
            var anaHedef = kart.getAttribute('data-ana-hedef') === '1';
            var katBadge = kart.querySelector('.badge-kategori');
            var kategori = katBadge ? katBadge.textContent.trim() : 'Genel';

            var acil = Boolean(tarih && /^\d{4}-\d{2}-\d{2}$/.test(tarih) && tarih <= ikiGunSonra);
            var onemli = (oncelik === 'Yüksek' || anaHedef);

            var kod = 'beklet';
            if (acil && onemli) kod = 'acil_onemli';
            else if (onemli) kod = 'onemli';
            else if (acil) kod = 'acil';

            kutular[kod].push({
                id: id,
                baslik: baslik,
                oncelik: oncelik,
                tarih: tarih,
                anaHedef: anaHedef,
                kategori: kategori
            });
        });

        Object.keys(kutular).forEach(function(kod) {
            var kutuEl = matris.querySelector('[data-matris-kutu="' + kod + '"]');
            if (!kutuEl) return;
            var listeEl = kutuEl.querySelector('[data-matris-liste]');
            var sayiEl = kutuEl.querySelector('[data-matris-sayi]');
            var items = kutular[kod];

            if (sayiEl) sayiEl.textContent = String(items.length);
            if (!listeEl) return;
            listeEl.innerHTML = '';

            if (items.length === 0) {
                var bos = document.createElement('div');
                bos.className = 'matris-bos';
                bos.textContent = 'Bu kutuda görev yok.';
                listeEl.appendChild(bos);
                return;
            }

            items.forEach(function(item) {
                var card = document.createElement('article');
                card.className = 'matris-gorev-kart' + (item.anaHedef ? ' matris-kart-ana' : '');
                card.setAttribute('data-matris-kart', item.id);

                var ust = document.createElement('div');
                ust.className = 'matris-kart-ust';
                var h4 = document.createElement('h4');
                h4.className = 'matris-kart-baslik';
                if (item.anaHedef) {
                    var frog = document.createElement('span');
                    frog.className = 'matris-ana-ikon';
                    frog.title = 'Ana Hedef';
                    frog.textContent = '🐸 ';
                    h4.appendChild(frog);
                }
                h4.appendChild(document.createTextNode(item.baslik));
                ust.appendChild(h4);
                card.appendChild(ust);

                var meta = document.createElement('div');
                meta.className = 'matris-kart-meta';
                var oncSpan = document.createElement('span');
                oncSpan.textContent = item.oncelik;
                meta.appendChild(oncSpan);
                if (item.tarih) {
                    var tSpan = document.createElement('span');
                    tSpan.textContent = tarihTrFormat(item.tarih) || item.tarih;
                    meta.appendChild(tSpan);
                }
                var kSpan = document.createElement('span');
                kSpan.textContent = item.kategori;
                meta.appendChild(kSpan);
                card.appendChild(meta);

                var aks = document.createElement('div');
                aks.className = 'matris-kart-aksiyon';

                var form = document.createElement('form');
                form.method = 'POST';
                form.action = 'liste.php';
                form.setAttribute('data-ajax', 'gorev-toggle');
                form.style.display = 'inline';

                var hidId = document.createElement('input');
                hidId.type = 'hidden';
                hidId.name = 'gorev_id';
                hidId.value = item.id;
                var hidDur = document.createElement('input');
                hidDur.type = 'hidden';
                hidDur.name = 'durum_degistir';
                hidDur.value = '1';
                var tBtn = document.createElement('button');
                tBtn.type = 'submit';
                tBtn.className = 'matris-aksiyon-btn matris-tamamla-btn';
                tBtn.textContent = '✓ Tamamla';
                form.appendChild(hidId);
                form.appendChild(hidDur);
                form.appendChild(tBtn);

                var oBtn = document.createElement('button');
                oBtn.type = 'button';
                oBtn.className = 'matris-aksiyon-btn matris-odak-btn';
                oBtn.setAttribute('data-super-odak-ac', item.id);
                oBtn.textContent = 'Odaklan';

                aks.appendChild(form);
                aks.appendChild(oBtn);
                card.appendChild(aks);
                listeEl.appendChild(card);
            });
        });
    }

    function gorevFiltreyeUyuyorMu(durum, aktifFiltre) {
        if (!aktifFiltre || aktifFiltre === 'tumu') return true;
        if (aktifFiltre === 'tamamlanan') return durum === 'Tamamlandı';
        if (aktifFiltre === 'devam') return durum === 'Devam Ediyor';
        if (aktifFiltre === 'bekleyen') return durum === 'Planlanan' || durum === 'Ertelendi';
        return true;
    }

    function kartiYumusakSil(kart, callback) {
        kart.classList.add('kart-siliniyor');
        setTimeout(function() {
            if (kart.parentNode) {
                kart.parentNode.removeChild(kart);
            }
            if (typeof callback === 'function') callback();
        }, 260);
    }

    function gorevKartiGuncelle(kart, data) {
        var tamamlandi = Boolean(data.tamamlandi);
        kart.classList.toggle('gorev-kart-tamamlandi', tamamlandi);

        var toggleBtn = kart.querySelector('.hizli-tamamla-btn');
        if (toggleBtn) {
            toggleBtn.classList.toggle('tamamlandi', tamamlandi);
            toggleBtn.textContent = tamamlandi ? '✓' : '';
            toggleBtn.title = tamamlandi ? 'Geri Al' : 'Tamamlandı Olarak İşaretle';
        }

        var kanitlaBtn = kart.querySelector('[data-kanitla-ac]');
        if (kanitlaBtn) {
            kanitlaBtn.hidden = tamamlandi;
        }

        var kurbagaBtn = kart.querySelector('[data-kurbaga-sec]');
        if (kurbagaBtn) {
            kurbagaBtn.hidden = tamamlandi;
        }

        var odakBtn = kart.querySelector('[data-super-odak-ac]');
        if (odakBtn) {
            odakBtn.hidden = tamamlandi;
        }

        var anaHedef = Boolean(data.ana_hedef !== undefined ? data.ana_hedef : (kart.getAttribute('data-ana-hedef') === '1'));
        kart.setAttribute('data-ana-hedef', anaHedef ? '1' : '0');
        kart.classList.toggle('gorev-kart-kurbaga', !tamamlandi && anaHedef);
        var kurbagaEtiket = kart.querySelector('[data-kurbaga-etiket]');
        if (kurbagaEtiket) {
            kurbagaEtiket.hidden = !(!tamamlandi && anaHedef);
        }

        var gecikmeGun = (data.gecikme_gun !== undefined)
            ? Number(data.gecikme_gun || 0)
            : Number(kart.getAttribute('data-gecikme-gun') || 0);
        kart.classList.remove('gorev-gecikme-orta', 'gorev-gecikme-yuksek');
        if (!tamamlandi && gecikmeGun > 0) {
            kart.classList.add(gecikmeGun >= 3 ? 'gorev-gecikme-yuksek' : 'gorev-gecikme-orta');
        }
        var gecikmeEtiket = kart.querySelector('[data-gorev-gecikme-etiket]');
        if (gecikmeEtiket) {
            gecikmeEtiket.hidden = !(!tamamlandi && gecikmeGun > 0);
            var gSpan = gecikmeEtiket.querySelector('[data-gecikme-gun]');
            if (gSpan && gecikmeGun > 0) gSpan.textContent = String(gecikmeGun);
        }

        var odakEtiket = kart.querySelector('[data-gorev-odak-etiket]');
        if (odakEtiket && data.odak_dakika !== undefined) {
            var dk = Number(data.odak_dakika || 0);
            kart.setAttribute('data-odak-dakika', String(dk));
            odakEtiket.hidden = dk < 1;
            var dkSpan = odakEtiket.querySelector('[data-odak-dk]');
            if (dkSpan) dkSpan.textContent = String(dk);
        }

        var baslik = kart.querySelector('.gorev-baslik');
        if (baslik) {
            baslik.classList.toggle('ustu-cizili', tamamlandi);
        }

        var rozetAlan = kart.querySelector('[data-gorev-durum-rozet]');
        if (rozetAlan && data.durum_rozet_html) {
            rozetAlan.innerHTML = data.durum_rozet_html;
        }

        var kanitRozetAlan = kart.querySelector('[data-gorev-kanit-rozet]');
        if (kanitRozetAlan) {
            kanitRozetAlan.innerHTML = '';
            if (tamamlandi && data.kanitli) {
                var kBtn = document.createElement('button');
                kBtn.type = 'button';
                kBtn.className = 'badge kanitli-rozet-btn';
                kBtn.setAttribute('data-kanit-goruntule', '1');
                kBtn.setAttribute('data-kanit-baslik', data.gorev_baslik || (baslik ? baslik.textContent.trim() : ''));
                kBtn.setAttribute('data-kanit-notu', data.kanit_notu || '');
                kBtn.setAttribute('data-kanit-gorsel', data.kanit_gorsel || '');
                kBtn.textContent = 'Kanıtlı (+%25)';
                kanitRozetAlan.appendChild(kBtn);
            }
        }

        var kanitMini = kart.querySelector('[data-gorev-kanit-mini]');
        if (kanitMini) {
            kanitMini.hidden = !(tamamlandi && data.kanitli);
        }

        var selectEl = kart.querySelector('select[name="yeni_durum"]');
        if (selectEl && data.durum) {
            selectEl.value = data.durum;
            selectEl.setAttribute('data-onceki-durum', data.durum);
        }

        var odulAlan = kart.querySelector('[data-gorev-odul]');
        if (odulAlan) {
            odulAlan.innerHTML = '';
            if (Number(data.gorev_puan || 0) > 0) {
                var pSpan = document.createElement('span');
                pSpan.className = 'gorev-xp';
                pSpan.textContent = '+' + Number(data.gorev_puan) + ' Puan';
                odulAlan.appendChild(pSpan);
            }
            if (Number(data.gorev_elmas || 0) > 0) {
                var eSpan = document.createElement('span');
                eSpan.className = 'gorev-xp';
                eSpan.style.color = 'var(--mavi-kalkan)';
                eSpan.textContent = '💎 +' + Number(data.gorev_elmas);
                odulAlan.appendChild(eSpan);
            }
        }

        var beklemeRozet = kart.querySelector('[data-gorev-bekleme]');
        if (beklemeRozet) {
            var kalanSn = (!tamamlandi && data.kalan_bekleme) ? Number(data.kalan_bekleme) : 0;
            beklemeRozet.setAttribute('data-gorev-bekleme', String(Math.max(0, kalanSn)));
            if (kalanSn > 0) {
                var sureSpan = beklemeRozet.querySelector('[data-bekleme-sure]');
                if (sureSpan) {
                    sureSpan.textContent = data.kalan_bekleme_metin || beklemeMetniFormatla(kalanSn);
                }
                beklemeRozet.hidden = false;
            } else {
                beklemeRozet.hidden = true;
            }
        }

        var liste = kart.closest('.gorev-listesi');
        var aktifFiltre = liste ? liste.getAttribute('data-aktif-filtre') : 'tumu';
        if (!gorevFiltreyeUyuyorMu(data.durum, aktifFiltre)) {
            kartiYumusakSil(kart, gorevBosMesajiGuncelle);
            return;
        }

        // 'tumu' görünümünde tamamlananı alt katlanan listeye taşı, geri alınanı aktif listeye çıkar
        if (aktifFiltre === 'tumu') {
            var aktifListe = document.getElementById('aktifGorevListe');
            var tamamListe = document.getElementById('tamamlananGorevListe');
            if (aktifListe && tamamListe) {
                if (tamamlandi && kart.parentNode !== tamamListe) {
                    tamamListe.insertBefore(kart, tamamListe.firstChild);
                } else if (!tamamlandi && kart.parentNode !== aktifListe) {
                    var kurbagaKart = aktifListe.querySelector('.gorev-kart-kurbaga');
                    if (anaHedef || !kurbagaKart) {
                        aktifListe.insertBefore(kart, aktifListe.firstChild);
                    } else {
                        aktifListe.insertBefore(kart, kurbagaKart.nextSibling);
                    }
                }
                gorevBosMesajiGuncelle();
            }
        }
        matrisGorunumunuYenile();
    }

    // ---- 4B) ÖZEL SİLME / ONAY MODALI (#qbOnayModal) ----
    var bekleyenOnayForm = null;

    function onayModaliniAc(form) {
        var modal = document.getElementById('qbOnayModal');
        var mesajEl = document.getElementById('qbOnayMesaj');
        var evetBtn = document.getElementById('qbOnayEvetBtn');
        if (!modal) return false;

        bekleyenOnayForm = form;
        if (mesajEl) {
            mesajEl.textContent = form.getAttribute('data-onay-mesaj') || 'Silmek istediğine emin misin?';
        }
        if (evetBtn) {
            evetBtn.textContent = form.getAttribute('data-onay-btn') || 'Sil';
        }
        modal.hidden = false;
        odaklaKaydirmadan(evetBtn);
        return true;
    }

    function onayModaliniKapat() {
        var modal = document.getElementById('qbOnayModal');
        if (modal) modal.hidden = true;
        bekleyenOnayForm = null;
    }

    document.addEventListener('click', function(e) {
        if (e.target && e.target.id === 'qbOnayEvetBtn') {
            var hedefForm = bekleyenOnayForm;
            onayModaliniKapat();
            if (hedefForm) {
                hedefForm.dataset.onaylandi = '1';
                if (typeof hedefForm.requestSubmit === 'function') {
                    hedefForm.requestSubmit();
                } else {
                    hedefForm.dispatchEvent(new Event('submit', { bubbles: true, cancelable: true }));
                }
            }
            return;
        }
        if (e.target && e.target.closest && e.target.closest('[data-onay-iptal]')) {
            onayModaliniKapat();
        }
    });

    // ---- 5) MERKEZİ FORM OLAY DİNLEYİCİSİ ----
    document.addEventListener('submit', function(e) {
        var form = e.target;
        if (!form || !form.getAttribute) return;

        // Özel onay modalı kontrolü
        if (form.hasAttribute('data-onay-mesaj')) {
            if (form.dataset.onaylandi === '1') {
                delete form.dataset.onaylandi;
            } else {
                e.preventDefault();
                onayModaliniAc(form);
                return;
            }
        }

        var tur = form.getAttribute('data-ajax');
        if (!tur) return;

        if (e.defaultPrevented) return;
        e.preventDefault();

        var fd = new FormData();

        if (tur === 'gorev-hizli-ekle') {
            var hInput = form.querySelector('input[name="baslik"]');
            var hTarihInput = form.querySelector('input[name="hedef_tarih"]');
            var hOncelikSelect = form.querySelector('select[name="oncelik"]');
            var hKategoriSelect = form.querySelector('select[name="kategori"]');
            var hBtn = form.querySelector('button[type="submit"]');
            var hBaslik = hInput ? hInput.value.trim() : '';
            if (hBaslik.length < 2) {
                toastGoster('Görev en az 2 karakter olmalıdır.', 'hata');
                return;
            }

            fd.append('islem', 'gorev_hizli_ekle');
            fd.append('baslik', hBaslik);
            if (hTarihInput && hTarihInput.value) {
                fd.append('hedef_tarih', hTarihInput.value);
            }
            if (hOncelikSelect && hOncelikSelect.value) {
                fd.append('oncelik', hOncelikSelect.value);
            }
            if (hKategoriSelect && hKategoriSelect.value) {
                fd.append('kategori', hKategoriSelect.value);
            }

            ajaxIstekGonder(fd, hBtn).then(function(data) {
                if (!data || !data.basarili) return;
                if (hInput) hInput.value = '';
                if (hTarihInput) {
                    var bugunDeger = hTarihInput.getAttribute('data-bugun') || '';
                    if (bugunDeger) {
                        qbTarihDegeriniAyarla(hTarihInput, bugunDeger);
                        hizliTarihButonlariniSenkronla(bugunDeger);
                    }
                }
                if (hOncelikSelect) hOncelikSelect.value = 'Orta';
                if (hKategoriSelect) {
                    var genelVar = Array.prototype.some.call(hKategoriSelect.options, function(opt) {
                        return opt.value === 'Genel';
                    });
                    if (genelVar) hKategoriSelect.value = 'Genel';
                }
                var aktifListe = document.getElementById('aktifGorevListe');
                if (aktifListe && data.kart_html) {
                    var gecici = document.createElement('div');
                    gecici.innerHTML = data.kart_html;
                    var yeniKart = gecici.firstElementChild;
                    if (yeniKart) {
                        var kurbagaKart = aktifListe.querySelector('.gorev-kart-kurbaga');
                        if (kurbagaKart) {
                            aktifListe.insertBefore(yeniKart, kurbagaKart.nextSibling);
                        } else {
                            aktifListe.insertBefore(yeniKart, aktifListe.firstChild);
                        }
                    }
                    gorevBosMesajiGuncelle();
                    matrisGorunumunuYenile();
                }
            });
            return;
        }

        if (tur === 'rutin-ekle') {
            var rmBaslikInput = form.querySelector('input[name="baslik"]');
            var rmIkonSecili = form.querySelector('input[name="ikon"]:checked');
            var rmTurSecili = form.querySelector('input[name="kayit_turu"]:checked');
            var rmKayitTuru = rmTurSecili ? rmTurSecili.value : 'iyi';
            var rmHedefInput = form.querySelector('input[name="hedef_gun"]');
            var rmSiklikSelect = form.querySelector('select[name="siklik"]');
            var rmVakitSelect = form.querySelector('select[name="vakit"]');
            var rmKatSelect = form.querySelector('select[name="kategori"]');
            var rmSonrakiSelect = form.querySelector('select[name="sonraki_rutin_id"]');
            var rmUyari = document.getElementById('rutinModalUyari');
            var rmBtn = form.querySelector('button[type="submit"]');

            var rmBaslik = rmBaslikInput ? rmBaslikInput.value.trim() : '';
            var rmIkon = rmIkonSecili ? rmIkonSecili.value : (rmKayitTuru === 'birakma' ? '🚫' : '📋');
            var rmHedef = rmHedefInput ? rmHedefInput.value.trim() : '';

            if (rmBaslik.length < 2) {
                toastGoster(
                    rmKayitTuru === 'birakma'
                        ? 'Bırakma sayacı adı en az 2 karakter olmalıdır.'
                        : 'Alışkanlık adı en az 2 karakter olmalıdır.',
                    'hata'
                );
                return;
            }
            if (rmKayitTuru !== 'birakma' && rmHedef !== '' && (!/^\d+$/.test(rmHedef) || Number(rmHedef) < 1 || Number(rmHedef) > 365)) {
                toastGoster('Hedef gün sayısı 1 ile 365 arasında olmalıdır.', 'hata');
                return;
            }
            if (rmUyari) {
                rmUyari.hidden = true;
                rmUyari.textContent = '';
            }

            if (rmKayitTuru === 'birakma') {
                fd.append('islem', 'birakma_ekle');
                fd.append('baslik', rmBaslik);
                fd.append('ikon', rmIkon);
            } else {
                fd.append('islem', 'rutin_ekle');
                fd.append('kayit_turu', 'iyi');
                fd.append('baslik', rmBaslik);
                fd.append('ikon', rmIkon);
                fd.append('hedef_gun', rmHedef !== '' ? rmHedef : '30');
                if (rmSiklikSelect) fd.append('siklik', rmSiklikSelect.value);
                if (rmVakitSelect) fd.append('vakit', rmVakitSelect.value);
                if (rmKatSelect) fd.append('kategori', rmKatSelect.value);
                if (rmSonrakiSelect) fd.append('sonraki_rutin_id', rmSonrakiSelect.value);
            }

            ajaxIstekGonder(fd, rmBtn).then(function(data) {
                if (!data || !data.basarili) {
                    return;
                }

                var rModal = document.getElementById('rutinEkleModal');
                if (rModal) rModal.hidden = true;
                rutinIkonPopoverKapat();
                form.reset();
                var gelismisDetay = document.getElementById('rutinGelismisDetay');
                if (gelismisDetay) gelismisDetay.open = false;
                var seciliIkonSpan = document.getElementById('rutinSeciliIkonGosterge');
                if (seciliIkonSpan) seciliIkonSpan.textContent = '📋';

                if (data.kayit_turu === 'birakma') {
                    var bListe = document.getElementById('birakmaSayacListe');
                    if (bListe && data.kart_html) {
                        var bBos = bListe.querySelector('.bos-durum-mini');
                        if (bBos) bBos.remove();
                        var geciciB = document.createElement('div');
                        geciciB.innerHTML = data.kart_html;
                        var yeniBirakmaKart = geciciB.firstElementChild;
                        if (yeniBirakmaKart) bListe.appendChild(yeniBirakmaKart);
                    }
                    rutinSekmesiGec('birakma');
                    return;
                }

                var rListe = document.getElementById('rutinSatirListe');
                if (rListe && data.kart_html) {
                    var bosMesaj = rListe.querySelector('.bos-durum-mini');
                    if (bosMesaj) bosMesaj.remove();
                    var geciciR = document.createElement('div');
                    geciciR.innerHTML = data.kart_html;
                    var yeniRutinKart = geciciR.firstElementChild;
                    if (yeniRutinKart) {
                        if (rListe.getAttribute('data-vakit-gruplama') === '1' && data.rutin && data.rutin.vakit) {
                            var vakitGrup = rListe.querySelector('[data-vakit-grup="' + data.rutin.vakit + '"]');
                            var vakitListe = rListe.querySelector('[data-vakit-liste="' + data.rutin.vakit + '"]');
                            if (vakitGrup && vakitListe) {
                                vakitGrup.hidden = false;
                                vakitListe.appendChild(yeniRutinKart);
                            } else {
                                rListe.appendChild(yeniRutinKart);
                            }
                        } else {
                            rListe.appendChild(yeniRutinKart);
                        }
                    }
                }
                if (rmSonrakiSelect && data.rutin && data.rutin.id) {
                    var yeniOpt = document.createElement('option');
                    yeniOpt.value = data.rutin.id;
                    yeniOpt.textContent = (data.rutin.ikon || '📋') + ' ' + (data.rutin.baslik || '');
                    rmSonrakiSelect.appendChild(yeniOpt);
                }
                rutinSekmesiGec('iyi');
            });
            return;
        }

        if (tur === 'gorev-toggle' || tur === 'gorev-durum') {
            var gorevIdInput = form.querySelector('input[name="gorev_id"]');
            var gorevId = gorevIdInput ? gorevIdInput.value : '';
            var selectEl = form.querySelector('select[name="yeni_durum"]');
            var submitBtn = form.querySelector('button[type="submit"]');
            var kilit = selectEl || submitBtn;

            fd.append('islem', 'gorev_durum');
            fd.append('gorev_id', gorevId);
            if (selectEl) {
                fd.append('yeni_durum', selectEl.value);
            }

            ajaxIstekGonder(fd, kilit).then(function(data) {
                var kart = form.closest('[data-gorev-kart]') || document.querySelector('[data-gorev-kart="' + gorevId + '"]');
                if (data && data.basarili && kart) {
                    gorevKartiGuncelle(kart, data);
                    if (data.tamamlandi && data.ana_hedef) {
                        gorevKapanisNotunuGoster(data.gorev_baslik || '', data.ozet);
                    }
                } else if (selectEl) {
                    var eski = selectEl.getAttribute('data-onceki-durum');
                    if (eski) selectEl.value = eski;
                }
            });
            return;
        }

        if (tur === 'gorev-sil') {
            var silIdInput = form.querySelector('input[name="id"]');
            var silBtn = form.querySelector('button[type="submit"]');
            fd.append('islem', 'gorev_sil');
            fd.append('gorev_id', silIdInput ? silIdInput.value : '');

            ajaxIstekGonder(fd, silBtn).then(function(data) {
                var kart = form.closest('[data-gorev-kart]');
                if (data && data.basarili && kart) {
                    kartiYumusakSil(kart, function() {
                        gorevBosMesajiGuncelle();
                        matrisGorunumunuYenile();
                    });
                }
            });
            return;
        }

        if (tur === 'rutin-sil') {
            var rsIdInput = form.querySelector('input[name="id"]');
            var rsBtn = form.querySelector('button[type="submit"]');
            var silinenRId = rsIdInput ? rsIdInput.value : '';
            fd.append('islem', 'rutin_sil');
            fd.append('rutin_id', silinenRId);

            ajaxIstekGonder(fd, rsBtn).then(function(data) {
                var kart = form.closest('[data-rutin-kart]');
                if (data && data.basarili && kart) {
                    var sSelect = document.getElementById('rutinModalSonraki');
                    if (sSelect && silinenRId) {
                        var sOpt = sSelect.querySelector('option[value="' + silinenRId + '"]');
                        if (sOpt) sOpt.remove();
                    }
                    kartiYumusakSil(kart, rutinBosMesajiKontrolEt);
                }
            });
            return;
        }

        if (tur === 'birakma-boz') {
            var bbIdInput = form.querySelector('input[name="birakma_id"]');
            var bbBtn = form.querySelector('button[type="submit"]');
            fd.append('islem', 'birakma_boz');
            fd.append('birakma_id', bbIdInput ? bbIdInput.value : '');

            ajaxIstekGonder(fd, bbBtn).then(function(data) {
                var kart = form.closest('[data-birakma-kart]');
                if (!data || !data.basarili || !kart) return;
                var temizEl = kart.querySelector('[data-birakma-temiz]');
                var enUzunEl = kart.querySelector('[data-birakma-en-uzun]');
                var bozmaEl = kart.querySelector('[data-birakma-bozma]');
                if (temizEl && data.temiz_gun !== undefined) sayacDegeriniYaz(temizEl, data.temiz_gun);
                if (enUzunEl && data.en_uzun_seri !== undefined) sayacDegeriniYaz(enUzunEl, data.en_uzun_seri);
                if (bozmaEl && data.toplam_bozma !== undefined) sayacDegeriniYaz(bozmaEl, data.toplam_bozma);
            });
            return;
        }

        if (tur === 'birakma-sil') {
            var bsIdInput = form.querySelector('input[name="id"]');
            var bsBtn = form.querySelector('button[type="submit"]');
            fd.append('islem', 'birakma_sil');
            fd.append('birakma_id', bsIdInput ? bsIdInput.value : '');

            ajaxIstekGonder(fd, bsBtn).then(function(data) {
                var kart = form.closest('[data-birakma-kart]');
                if (data && data.basarili && kart) {
                    kartiYumusakSil(kart, birakmaBosMesajiKontrolEt);
                }
            });
            return;
        }

        if (tur === 'rutin-tamamla') {
            var rIdInput = form.querySelector('input[name="rutin_id"]');
            var rBtn = form.querySelector('button[type="submit"]');
            fd.append('islem', 'rutin_tamamla');
            fd.append('rutin_id', rIdInput ? rIdInput.value : '');

            ajaxIstekGonder(fd, rBtn).then(function(data) {
                var kart = form.closest('[data-rutin-kart]');
                if (!data || !data.basarili || !kart) return;

                kart.classList.add('rutin-kart-tamamlandi');
                var dugme = kart.querySelector('.duo-cember-dugme');
                if (dugme) dugme.classList.add('duo-dugme-tamam');

                var bar = kart.querySelector('.duo-cember-bar');
                if (bar) {
                    bar.setAttribute('stroke', '#58cc02');
                    var r = parseFloat(bar.getAttribute('r')) || 18;
                    var cevre = 2 * Math.PI * r;
                    var yuzde = Math.min(100, Number(data.yuzde || 0));
                    bar.setAttribute('stroke-dashoffset', String(cevre - (cevre * (yuzde / 100))));
                }

                var stkEl = kart.querySelector('[data-rutin-streak]');
                if (stkEl) sayacDegeriniYaz(stkEl, data.streak);

                var gucEl = kart.querySelector('[data-rutin-guc]');
                if (gucEl && data.guc_skoru !== undefined) {
                    sayacDegeriniYaz(gucEl, '%' + data.guc_skoru);
                }

                var haftaRozet = kart.querySelector('[data-rutin-hafta-rozet]');
                if (haftaRozet && data.hafta_rozet_metin) {
                    haftaRozet.textContent = data.hafta_rozet_metin;
                    haftaRozet.classList.toggle('tamam', Boolean(data.hafta_hedef_tuttu));
                }

                if (kart.classList.contains('rutin-satir-kart')) {
                    var tik = document.createElement('span');
                    tik.className = 'rutin-satir-tamam';
                    tik.title = 'Bugün tamamlandı';
                    tik.textContent = '✓';
                    form.parentNode.replaceChild(tik, form);
                } else {
                    var tamamEtiket = document.createElement('div');
                    tamamEtiket.className = 'rutin-tamamlandi-etiket';
                    tamamEtiket.textContent = '✓ Tamamlandı';
                    form.parentNode.replaceChild(tamamEtiket, form);
                }

                if (data.zincir_sonraki && data.zincir_sonraki.id) {
                    toastGoster('Sıradaki adım: ' + (data.zincir_sonraki.baslik || ''), 'bilgi');
                    var siradakiKart = document.querySelector('[data-rutin-kart="' + data.zincir_sonraki.id + '"]');
                    if (siradakiKart) {
                        siradakiKart.classList.remove('rutin-zincir-parlama');
                        void siradakiKart.offsetWidth;
                        siradakiKart.classList.add('rutin-zincir-parlama');
                        setTimeout(function() {
                            siradakiKart.classList.remove('rutin-zincir-parlama');
                        }, 2400);
                    }
                }
            });
            return;
        }

        if (tur === 'rutin-dondur') {
            var rdIdInput = form.querySelector('input[name="rutin_id"]');
            var rdBtn = form.querySelector('button[type="submit"]');
            fd.append('islem', 'rutin_dondur');
            fd.append('rutin_id', rdIdInput ? rdIdInput.value : '');

            ajaxIstekGonder(fd, rdBtn).then(function(data) {
                if (!data || !data.basarili) return;

                var rozet = document.createElement('span');
                rozet.className = 'badge badge-kategori';
                rozet.textContent = 'Kalkan Koruyor';
                if (form.parentNode) {
                    form.parentNode.replaceChild(rozet, form);
                }

                if (data.ozet && Number(data.ozet.dondurma_hakki || 0) <= 0) {
                    document.querySelectorAll('form[data-ajax="rutin-dondur"]').forEach(function(dForm) {
                        dForm.remove();
                    });
                }
            });
            return;
        }

        if (tur === 'magaza-al') {
            var urunInput = form.querySelector('input[name="urun"]');
            var mBtn = form.querySelector('button[type="submit"]');
            fd.append('islem', 'magaza_satin_al');
            fd.append('urun', urunInput ? urunInput.value : '');

            ajaxIstekGonder(fd, mBtn);
            return;
        }

        if (tur === 'challenge-al') {
            var chInput = form.querySelector('input[name="challenge_id"]');
            var chBtn = form.querySelector('button[type="submit"]');
            fd.append('islem', 'challenge_odul_al');
            fd.append('challenge_id', chInput ? chInput.value : '');

            ajaxIstekGonder(fd, chBtn);
            return;
        }

        if (tur === 'challenge-bonus-al') {
            var bBtn = form.querySelector('button[type="submit"]');
            fd.append('islem', 'challenge_bonus_al');
            ajaxIstekGonder(fd, bBtn);
            return;
        }

        if (tur === 'iksir-aktiflestir') {
            var iBtn = form.querySelector('button[type="submit"]');
            fd.append('islem', 'iksir_aktiflestir');
            ajaxIstekGonder(fd, iBtn);
            return;
        }

        if (tur === 'ayar-kaydet') {
            var submitter = e.submitter || form.querySelector('button[type="submit"]');
            var altIslemInput = form.querySelector('input[name="alt_islem"]');
            var altIslem = (submitter && submitter.getAttribute('data-alt-islem'))
                ? submitter.getAttribute('data-alt-islem')
                : (altIslemInput ? altIslemInput.value : '');

            fd.append('islem', 'ayar_kaydet');
            fd.append('alt_islem', altIslem);

            var anahtarInput = form.querySelector('input[name="anahtar"]');
            var degerInput = form.querySelector('input[name="deger"]');
            if (anahtarInput && degerInput) {
                fd.append('anahtar', anahtarInput.value);
                fd.append('deger', degerInput.value);
            }

            var saatInput = form.querySelector('input[name="gun_sifirlama_saati"]');
            if (saatInput) {
                fd.append('gun_sifirlama_saati', saatInput.value);
            }
            var gsBaslikInput = form.querySelector('input[name="geri_sayim_baslik"]');
            var gsTarihInput = form.querySelector('input[name="geri_sayim_tarih"]');
            if (gsBaslikInput) {
                fd.append('geri_sayim_baslik', altIslem === 'geri_sayim_temizle' ? '' : gsBaslikInput.value.trim());
            }
            if (gsTarihInput) {
                fd.append('geri_sayim_tarih', altIslem === 'geri_sayim_temizle' ? '' : gsTarihInput.value);
            }

            ajaxIstekGonder(fd, submitter).then(function(data) {
                if (!data || !data.basarili) return;
                if (altIslem === 'anahtar_degistir' && anahtarInput && degerInput && data.ayarlar) {
                    var kAd = anahtarInput.value;
                    var acikMi = Boolean(data.ayarlar[kAd]);
                    degerInput.value = acikMi ? '0' : '1';
                    var swBtn = form.querySelector('[data-anahtar-btn="' + kAd + '"]');
                    if (swBtn) {
                        swBtn.classList.toggle('acik', acikMi);
                        swBtn.setAttribute('aria-checked', acikMi ? 'true' : 'false');
                        var swMetin = swBtn.querySelector('.qb-switch-metin');
                        if (swMetin) swMetin.textContent = acikMi ? 'Açık' : 'Kapalı';
                    }
                    var durumEl = document.querySelector('[data-anahtar-durum="' + kAd + '"]');
                    if (durumEl) {
                        if (kAd === 'rutin_vakit_gruplama') {
                            durumEl.textContent = acikMi ? 'Açık (Sabah / Öğle / Akşam / Genel)' : 'Kapalı (Düz liste)';
                        } else if (kAd === 'kapanis_notu_aktif') {
                            durumEl.textContent = acikMi ? 'Açık (Pomodoro ve Ana Hedef bitişinde)' : 'Kapalı';
                        }
                    }
                    return;
                }
                if (altIslem === 'geri_sayim_temizle') {
                    if (gsBaslikInput) gsBaslikInput.value = '';
                    if (gsTarihInput) qbTarihDegeriniAyarla(gsTarihInput, '');
                }
                var efEl = document.getElementById('ayarEfektifTarih');
                if (efEl && data.efektif_bugun) {
                    var trParca = String(data.efektif_bugun).split('-');
                    efEl.textContent = (trParca.length === 3) ? (trParca[2] + '.' + trParca[1] + '.' + trParca[0]) : data.efektif_bugun;
                }
                var aktifSaatEl = document.getElementById('ayarAktifSaat');
                if (aktifSaatEl && data.aktif_saat_metin) {
                    aktifSaatEl.textContent = data.aktif_saat_metin;
                }
                var bekleyenBilgi = document.getElementById('geceKusuBekleyenBilgi');
                if (bekleyenBilgi && data.bekleyen_saat !== undefined) {
                    var bSaatEl = document.getElementById('bekleyenSaatMetin');
                    var bTarihEl = document.getElementById('bekleyenTarihMetin');
                    if (data.bekleyen_saat !== null && data.bekleyen_saat_metin && data.bekleyen_aktif_tarih_tr) {
                        if (bSaatEl) bSaatEl.textContent = data.bekleyen_saat_metin;
                        if (bTarihEl) bTarihEl.textContent = data.bekleyen_aktif_tarih_tr;
                        bekleyenBilgi.hidden = false;
                    } else {
                        bekleyenBilgi.hidden = true;
                    }
                }
            });
            return;
        }

        if (tur === 'kisisel-odul-ekle') {
            var koBaslikInput = form.querySelector('input[name="baslik"]');
            var koFiyatInput = form.querySelector('input[name="fiyat"]');
            var koBtn = form.querySelector('button[type="submit"]');
            var koBaslik = koBaslikInput ? koBaslikInput.value.trim() : '';
            var koFiyat = koFiyatInput ? koFiyatInput.value.trim() : '';

            if (koBaslik.length < 2) {
                toastGoster('Ödül adı en az 2 karakter olmalıdır.', 'hata');
                return;
            }

            fd.append('islem', 'kisisel_odul_ekle');
            fd.append('baslik', koBaslik);
            fd.append('fiyat', koFiyat);

            ajaxIstekGonder(fd, koBtn).then(function(data) {
                if (!data || !data.basarili) return;
                if (koBaslikInput) koBaslikInput.value = '';
                if (koFiyatInput) koFiyatInput.value = '50';

                var liste = document.getElementById('kisiselOdulListe');
                if (liste && data.kart_html) {
                    var bosMesaj = liste.querySelector('.bos-durum-mini');
                    if (bosMesaj) bosMesaj.remove();
                    var geciciK = document.createElement('div');
                    geciciK.innerHTML = data.kart_html;
                    var yeniKart = geciciK.firstElementChild;
                    if (yeniKart) {
                        liste.appendChild(yeniKart);
                    }
                }
            });
            return;
        }

        if (tur === 'kisisel-odul-al') {
            var koaIdInput = form.querySelector('input[name="odul_id"]');
            var koaBtn = form.querySelector('button[type="submit"]');
            fd.append('islem', 'kisisel_odul_al');
            fd.append('odul_id', koaIdInput ? koaIdInput.value : '');

            ajaxIstekGonder(fd, koaBtn).then(function(data) {
                var kart = form.closest('[data-kisisel-odul-kart]');
                if (!data || !data.basarili || !kart) return;
                var kullanimEl = kart.querySelector('[data-kisisel-kullanim]');
                if (kullanimEl && data.kullanim !== undefined) {
                    sayacDegeriniYaz(kullanimEl, data.kullanim);
                }
            });
            return;
        }

        if (tur === 'kisisel-odul-sil') {
            var kosIdInput = form.querySelector('input[name="odul_id"]');
            var kosBtn = form.querySelector('button[type="submit"]');
            fd.append('islem', 'kisisel_odul_sil');
            fd.append('odul_id', kosIdInput ? kosIdInput.value : '');

            ajaxIstekGonder(fd, kosBtn).then(function(data) {
                var kart = form.closest('[data-kisisel-odul-kart]');
                if (data && data.basarili && kart) {
                    kartiYumusakSil(kart, function() {
                        var liste = document.getElementById('kisiselOdulListe');
                        if (liste && !liste.querySelector('[data-kisisel-odul-kart]') && !liste.querySelector('.bos-durum-mini')) {
                            liste.innerHTML =
                                '<div class="bos-durum-mini" style="grid-column: 1 / -1;">' +
                                    '<div class="bos-durum-mini-metin">' +
                                        '<strong>Henüz kişisel ödül eklemedin.</strong>' +
                                        '<span>Yukarıdaki alandan kendine motivasyon ödülleri ekleyebilirsin!</span>' +
                                    '</div>' +
                                '</div>';
                        }
                    });
                }
            });
            return;
        }

        if (tur === 'gorev-kanitli') {
            var kGorevId = form.querySelector('input[name="gorev_id"]');
            var kNotu = form.querySelector('textarea[name="kanit_notu"]');
            var kDosya = form.querySelector('input[name="kanit_gorsel"]');
            var kUyari = document.getElementById('kanitUyari');
            var kBtn = form.querySelector('button[type="submit"]');

            var notMetni = kNotu ? kNotu.value.trim() : '';
            var seciliDosya = (kDosya && kDosya.files && kDosya.files.length > 0) ? kDosya.files[0] : null;

            if (notMetni === '' && !seciliDosya) {
                toastGoster('Lütfen kısa bir kanıt notu yaz veya bir fotoğraf seç.', 'hata');
                return;
            }

            if (kUyari) {
                kUyari.hidden = true;
                kUyari.textContent = '';
            }

            var gonderKanit = function(islenmisDosya) {
                if (islenmisDosya && islenmisDosya.size > 3 * 1024 * 1024) {
                    toastGoster('Seçilen fotoğraf sıkıştırmadan sonra bile 3 MB sınırını aşıyor.', 'hata');
                    return;
                }

                var kFd = new FormData();
                kFd.append('islem', 'gorev_kanitli_tamamla');
                kFd.append('gorev_id', kGorevId ? kGorevId.value : '');
                kFd.append('kanit_notu', notMetni);
                if (islenmisDosya) {
                    kFd.append('kanit_gorsel', islenmisDosya, islenmisDosya.name || 'kanit.jpg');
                }

                ajaxIstekGonder(kFd, kBtn).then(function(data) {
                    if (!data || !data.basarili) {
                        return;
                    }

                    var modal = document.getElementById('kanitModal');
                    if (modal) modal.hidden = true;

                    var gId = kGorevId ? kGorevId.value : '';
                    var kart = document.querySelector('[data-gorev-kart="' + gId + '"]');
                    if (kart) {
                        gorevKartiGuncelle(kart, data);
                    }
                    if (data.ana_hedef) {
                        gorevKapanisNotunuGoster(data.gorev_baslik || '', data.ozet);
                    }
                });
            };

            if (seciliDosya) {
                gorseliSikistir(seciliDosya, 1200, 0.8).then(gonderKanit);
            } else {
                gonderKanit(null);
            }
            return;
        }

        if (tur === 'kategori-ekle') {
            var katInput = form.querySelector('input[name="kategori_adi"]');
            var katBtn = form.querySelector('button[type="submit"]');
            var katAd = katInput ? katInput.value.trim() : '';
            if (katAd.length < 2) {
                toastGoster('Alan adı en az 2 karakter olmalıdır.', 'hata');
                return;
            }
            fd.append('islem', 'kategori_ekle');
            fd.append('kategori_adi', katAd);

            ajaxIstekGonder(fd, katBtn).then(function(data) {
                if (!data || !data.basarili) return;
                if (katInput) katInput.value = '';
                var grid = document.getElementById('yetenekAgaciGrid');
                if (grid && data.kart_html) {
                    var geciciY = document.createElement('div');
                    geciciY.innerHTML = data.kart_html;
                    var yeniYKart = geciciY.firstElementChild;
                    if (yeniYKart) grid.appendChild(yeniYKart);
                }
            });
            return;
        }

        if (tur === 'jeton-bozdur') {
            var jbBtn = form.querySelector('button[type="submit"]');
            fd.append('islem', 'jeton_bozdur');
            ajaxIstekGonder(fd, jbBtn);
            return;
        }

        if (tur === 'surpriz-kutu-ac') {
            var skTurInput = form.querySelector('input[name="odeme_turu"]');
            var skBtn = form.querySelector('button[type="submit"]');
            fd.append('islem', 'surpriz_kutu_ac');
            fd.append('odeme_turu', skTurInput ? skTurInput.value : 'jeton');

            ajaxIstekGonder(fd, skBtn).then(function(data) {
                if (!data || !data.basarili) return;
                if (!data.mesaj && data.odul_baslik) {
                    toastGoster('Sandık Ödülü: ' + data.odul_baslik, 'basari');
                }
            });
            return;
        }

        if (tur === 'kapanis-notu-kaydet') {
            var knKaynak = form.querySelector('input[name="kaynak"]');
            var knBaslik = form.querySelector('input[name="baslik"]');
            var knNot = form.querySelector('input[name="not"]');
            var knBtn = form.querySelector('button[type="submit"]');
            var notMetni = knNot ? knNot.value.trim() : '';
            if (!notMetni) {
                toastGoster('Kaydetmek için kısa bir not yazmalısın.', 'hata');
                return;
            }
            fd.append('islem', 'kapanis_notu_kaydet');
            fd.append('kaynak', knKaynak ? knKaynak.value : 'pomodoro');
            fd.append('baslik', knBaslik ? knBaslik.value : '');
            fd.append('not', notMetni);

            ajaxIstekGonder(fd, knBtn).then(function(data) {
                if (!data || !data.basarili) return;
                if (knNot) knNot.value = '';
                form.hidden = true;
            });
        }
    });

    // ---- 6) KANIT, ÖNİZLEME, ALIŞKANLIK & ONAY MODALLARI ----
    function hizliTarihButonlariniSenkronla(seciliTarih) {
        document.querySelectorAll('[data-hizli-tarih]').forEach(function(btn) {
            btn.classList.toggle('aktif', btn.getAttribute('data-hizli-tarih') === seciliTarih);
        });
    }

    function hizliGorevKutusunaOdaklan() {
        var kutu = document.getElementById('hizli-ekle');
        var girdi = document.getElementById('hizliGorevInput');
        if (!kutu) return;
        var rect = kutu.getBoundingClientRect();
        if (rect.top < 12 || rect.bottom > window.innerHeight - 12) {
            kutu.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
        }
        kutu.classList.remove('hizli-odak-vurgu');
        void kutu.offsetWidth;
        kutu.classList.add('hizli-odak-vurgu');
        setTimeout(function() {
            kutu.classList.remove('hizli-odak-vurgu');
        }, 900);
        if (girdi) {
            setTimeout(function() { odaklaKaydirmadan(girdi); }, 180);
        }
    }

    var aktifIkonTetik = null;

    function rutinIkonPopoverKapat() {
        var pop = document.getElementById('rutinIkonPopover');
        var tetik = aktifIkonTetik || document.getElementById('rutinIkonTetikBtn');
        if (pop) pop.hidden = true;
        if (tetik) tetik.setAttribute('aria-expanded', 'false');
        aktifIkonTetik = null;
    }

    function rutinIkonPopoverKonumla() {
        var pop = document.getElementById('rutinIkonPopover');
        var tetik = aktifIkonTetik || document.getElementById('rutinIkonTetikBtn');
        if (!pop || pop.hidden || !tetik) return;
        if (!tetikleyiciGorunurMu(tetik)) {
            rutinIkonPopoverKapat();
            return;
        }
        var rect = tetik.getBoundingClientRect();
        var pw = pop.offsetWidth || 288;
        var ph = pop.offsetHeight || 160;
        var margin = 10;
        var left = rect.left;
        if (left + pw > window.innerWidth - margin) {
            left = Math.max(margin, window.innerWidth - pw - margin);
        }
        if (left < margin) left = margin;
        var top = rect.bottom + 6;
        if (top + ph > window.innerHeight - margin && rect.top - ph - 6 >= margin) {
            top = rect.top - ph - 6;
        }
        pop.style.left = Math.round(left) + 'px';
        pop.style.top = Math.round(top) + 'px';
    }

    function rutinIkonPopoverAc(tetik) {
        var pop = document.getElementById('rutinIkonPopover');
        if (!pop || !tetik) return;
        aktifIkonTetik = tetik;
        pop.hidden = false;
        tetik.setAttribute('aria-expanded', 'true');
        rutinIkonPopoverKonumla();
    }

    window.addEventListener('scroll', function() {
        var pop = document.getElementById('rutinIkonPopover');
        if (pop && !pop.hidden) {
            rutinIkonPopoverKonumla();
        }
    }, true);

    window.addEventListener('resize', function() {
        var pop = document.getElementById('rutinIkonPopover');
        if (pop && !pop.hidden) {
            rutinIkonPopoverKonumla();
        }
    });

    function modallariKapat() {
        var m1 = document.getElementById('kanitModal');
        var m2 = document.getElementById('kanitOnizlemeModal');
        var m3 = document.getElementById('rutinEkleModal');
        var m4 = document.getElementById('superOdakModal');
        var m5 = document.getElementById('hizliTemizlikModal');
        if (m1) m1.hidden = true;
        if (m2) m2.hidden = true;
        if (m3) m3.hidden = true;
        if (m4) m4.hidden = true;
        if (m5) m5.hidden = true;
        rutinIkonPopoverKapat();
        onayModaliniKapat();
    }

    // ---- 6B) KURBAĞAYI YE & SÜPER ODAK MODALI (GÖREV KAVANOZU) ----
    var aktifSuperOdakGorevId = '';

    function bekleyenGorevKartlariniGetir() {
        var aktifListe = document.getElementById('aktifGorevListe');
        if (!aktifListe) return [];
        return Array.prototype.slice.call(
            aktifListe.querySelectorAll('[data-gorev-kart]:not(.gorev-kart-tamamlandi)')
        );
    }

    function superOdakModaliniGoster(kart) {
        var modal = document.getElementById('superOdakModal');
        var baslikEl = document.getElementById('superOdakGorevBaslik');
        var metaEl = document.getElementById('superOdakMeta');
        var pomoLink = document.getElementById('superOdakPomodoroLink');
        var baskaBtn = document.getElementById('superOdakBaskaBtn');
        if (!modal || !kart) return;

        var gId = kart.getAttribute('data-gorev-kart') || '';
        var gBaslik = kart.getAttribute('data-gorev-baslik') || '';
        var gOncelik = kart.getAttribute('data-gorev-oncelik') || 'Orta';
        var gTarih = kart.getAttribute('data-gorev-tarih') || '';
        var gTarihMesaj = kart.getAttribute('data-gorev-tarih-mesaj') || '';
        var gGecikme = Number(kart.getAttribute('data-gecikme-gun') || 0);
        var gOdak = Number(kart.getAttribute('data-odak-dakika') || 0);
        var anaHedef = kart.getAttribute('data-ana-hedef') === '1';

        aktifSuperOdakGorevId = gId;
        if (baslikEl) baslikEl.textContent = gBaslik;

        if (metaEl) {
            metaEl.innerHTML = '';
            var oncelikSpan = document.createElement('span');
            oncelikSpan.className = 'badge badge-kategori';
            oncelikSpan.textContent = gOncelik;
            metaEl.appendChild(oncelikSpan);

            if (anaHedef) {
                var frogSpan = document.createElement('span');
                frogSpan.className = 'badge-kurbaga-etiket';
                frogSpan.textContent = '🐸 Ana Hedef';
                metaEl.appendChild(frogSpan);
            }

            if (gTarih) {
                var tarihSpan = document.createElement('span');
                tarihSpan.className = 'badge badge-kategori';
                tarihSpan.textContent = gTarih + (gGecikme > 0 ? (' · ' + gGecikme + 'g gecikti') : (gTarihMesaj ? (' · ' + gTarihMesaj) : ''));
                metaEl.appendChild(tarihSpan);
            }

            if (gOdak > 0) {
                var odakSpan = document.createElement('span');
                odakSpan.className = 'gorev-odak-etiket';
                odakSpan.textContent = gOdak + ' dk odak';
                metaEl.appendChild(odakSpan);
            }
        }

        if (pomoLink) {
            pomoLink.href = 'pomodoro.php?gorev_id=' + encodeURIComponent(gId);
        }
        if (baskaBtn) {
            baskaBtn.disabled = bekleyenGorevKartlariniGetir().length <= 1;
        }
        modal.hidden = false;
    }

    function rastgeleSuperOdakSec(haricId) {
        var kartlar = bekleyenGorevKartlariniGetir();
        if (kartlar.length === 0) {
            toastGoster('Seçilecek bekleyen görev kalmadı!', 'bilgi');
            return;
        }
        var adaylar = kartlar;
        if (haricId && kartlar.length > 1) {
            adaylar = kartlar.filter(function(k) {
                return k.getAttribute('data-gorev-kart') !== haricId;
            });
            if (adaylar.length === 0) adaylar = kartlar;
        }
        var secilen = adaylar[Math.floor(Math.random() * adaylar.length)];
        superOdakModaliniGoster(secilen);
    }

    // ---- 6C) HIZLI TEMİZLİK MODU (SPEED RUN) ----
    var htKuyruk = [];
    var htBaslangicToplam = 0;
    var htTamamlananSayi = 0;
    var htErtelenenSayi = 0;
    var htAtlananSayi = 0;
    var htSilinenSayi = 0;
    var htTemizlenenSayi = 0;
    var htSiralamaModu = 'kolaydan_zora';

    function htOncelikSinifiGetir(oncelik) {
        if (oncelik === 'Yüksek') return 'badge-yuksek';
        if (oncelik === 'Düşük') return 'badge-dusuk';
        return 'badge-orta';
    }

    function htOncelikAgirligi(oncelik) {
        if (oncelik === 'Yüksek') return 3;
        if (oncelik === 'Orta') return 2;
        return 1;
    }

    function htKuyruguSirala(mod) {
        htSiralamaModu = mod || 'kolaydan_zora';

        document.querySelectorAll('[data-ht-sira]').forEach(function(btn) {
            btn.classList.toggle('aktif', btn.getAttribute('data-ht-sira') === htSiralamaModu);
        });

        if (htKuyruk.length <= 1) return;

        if (htSiralamaModu === 'rastgele') {
            for (var i = htKuyruk.length - 1; i > 0; i--) {
                var j = Math.floor(Math.random() * (i + 1));
                var gecici = htKuyruk[i];
                htKuyruk[i] = htKuyruk[j];
                htKuyruk[j] = gecici;
            }
            return;
        }

        htKuyruk.sort(function(a, b) {
            var agirA = htOncelikAgirligi(a.oncelik);
            var agirB = htOncelikAgirligi(b.oncelik);
            if (agirA !== agirB) {
                return htSiralamaModu === 'zordan_kolaya' ? (agirB - agirA) : (agirA - agirB);
            }
            var tarihA = a.tarih || '9999-12-31';
            var tarihB = b.tarih || '9999-12-31';
            if (tarihA !== tarihB) {
                return tarihA.localeCompare(tarihB);
            }
            return a.siraNo - b.siraNo;
        });
    }

    function htKartTarihiniGuncelle(kart, yeniTarih, yeniTarihTr) {
        if (!kart) return;
        kart.setAttribute('data-gorev-tarih', yeniTarih || '');
        kart.setAttribute('data-gorev-tarih-mesaj', 'Yarın');
        kart.setAttribute('data-gecikme-gun', '0');
        kart.classList.remove('gorev-gecikme-orta', 'gorev-gecikme-yuksek');

        var gecikmeEtiket = kart.querySelector('[data-gorev-gecikme-etiket]');
        if (gecikmeEtiket) gecikmeEtiket.hidden = true;

        var meta = kart.querySelector('.gorev-meta');
        if (meta && yeniTarihTr) {
            var tarihSpan = null;
            Array.prototype.some.call(meta.children, function(c) {
                if (c.textContent && (c.textContent.indexOf('Son:') !== -1 || c.textContent.indexOf('Tarih:') !== -1)) {
                    tarihSpan = c;
                    return true;
                }
                return false;
            });
            if (tarihSpan) {
                tarihSpan.textContent = 'Son: ' + yeniTarihTr + ' (Yarın)';
            } else {
                var yeniSpan = document.createElement('span');
                yeniSpan.textContent = 'Son: ' + yeniTarihTr + ' (Yarın)';
                meta.insertBefore(yeniSpan, meta.firstChild);
            }
        }
        matrisGorunumunuYenile();
    }

    function htArayuzuGuncelle() {
        var modal = document.getElementById('hizliTemizlikModal');
        if (!modal) return;

        var aktifAlan = document.getElementById('htAktifAlan');
        var bitisAlan = document.getElementById('htBitisAlan');
        var ilerlemeMetin = document.getElementById('htIlerlemeMetin');
        var temizlenenEl = document.getElementById('htTemizlenenSayac');
        var ilerlemeBar = document.getElementById('htIlerlemeBar');

        if (temizlenenEl) temizlenenEl.textContent = String(htTemizlenenSayi);

        var bitenAdet = Math.max(0, htBaslangicToplam - htKuyruk.length);
        var yuzde = htBaslangicToplam > 0 ? Math.min(100, Math.round((bitenAdet / htBaslangicToplam) * 100)) : 100;

        if (htKuyruk.length === 0) {
            if (ilerlemeMetin) ilerlemeMetin.textContent = htBaslangicToplam + ' / ' + htBaslangicToplam + ' görev';
            if (ilerlemeBar) ilerlemeBar.style.width = '100%';
            if (aktifAlan) aktifAlan.hidden = true;
            if (bitisAlan) {
                var ozetEl = document.getElementById('htBitisOzet');
                if (ozetEl) {
                    var parcalar = [];
                    if (htTamamlananSayi > 0) parcalar.push(htTamamlananSayi + ' tamamlandı');
                    if (htErtelenenSayi > 0) parcalar.push(htErtelenenSayi + ' yarına ertelendi');
                    if (htSilinenSayi > 0) parcalar.push(htSilinenSayi + ' silindi');
                    if (htAtlananSayi > 0) parcalar.push(htAtlananSayi + ' atlandı');
                    ozetEl.textContent = parcalar.length > 0
                        ? ('Bu turda: ' + parcalar.join(' · ') + '.')
                        : 'Tüm görevler gözden geçirildi.';
                }
                bitisAlan.hidden = false;
            }
            return;
        }

        if (aktifAlan) aktifAlan.hidden = false;
        if (bitisAlan) bitisAlan.hidden = true;

        var suankiSira = Math.min(htBaslangicToplam, bitenAdet + 1);
        if (ilerlemeMetin) ilerlemeMetin.textContent = suankiSira + ' / ' + htBaslangicToplam + ' görev';
        if (ilerlemeBar) ilerlemeBar.style.width = yuzde + '%';

        var aktif = htKuyruk[0];
        var katEl = document.getElementById('htGorevKategori');
        var oncEl = document.getElementById('htGorevOncelik');
        var anaEl = document.getElementById('htGorevAnaHedef');
        var atlandiEl = document.getElementById('htGorevAtlandiEtiket');
        var baslikEl = document.getElementById('htGorevBaslik');
        var tarihEl = document.getElementById('htGorevTarih');

        if (katEl) katEl.textContent = aktif.kategori || 'Genel';
        if (oncEl) {
            oncEl.className = 'badge ' + htOncelikSinifiGetir(aktif.oncelik);
            oncEl.textContent = aktif.oncelik || 'Orta';
        }
        if (anaEl) anaEl.hidden = !aktif.anaHedef;
        if (atlandiEl) atlandiEl.hidden = !aktif.atlandi;
        if (baslikEl) baslikEl.textContent = aktif.baslik || '';
        if (tarihEl) {
            if (aktif.tarih) {
                var trTarih = tarihTrFormat(aktif.tarih) || aktif.tarih;
                var ek = aktif.gecikme > 0
                    ? (' · ' + aktif.gecikme + ' gün gecikti')
                    : (aktif.tarihMesaj ? (' · ' + aktif.tarihMesaj) : '');
                tarihEl.textContent = 'Son tarih: ' + trTarih + ek;
            } else {
                tarihEl.textContent = 'Son tarih belirlenmemiş';
            }
        }
    }

    function hizliTemizlikModunuAc() {
        var modal = document.getElementById('hizliTemizlikModal');
        if (!modal) return;

        var kartlar = bekleyenGorevKartlariniGetir();
        if (kartlar.length === 0) {
            toastGoster('Bu sayfada gözden geçirilecek tamamlanmamış görev yok!', 'bilgi');
            return;
        }

        htKuyruk = kartlar.map(function(kart, idx) {
            var katBadge = kart.querySelector('.badge-kategori');
            return {
                id: kart.getAttribute('data-gorev-kart') || '',
                baslik: kart.getAttribute('data-gorev-baslik') || '',
                kategori: katBadge ? katBadge.textContent.trim() : 'Genel',
                oncelik: kart.getAttribute('data-gorev-oncelik') || 'Orta',
                tarih: kart.getAttribute('data-gorev-tarih') || '',
                tarihMesaj: kart.getAttribute('data-gorev-tarih-mesaj') || '',
                gecikme: Number(kart.getAttribute('data-gecikme-gun') || 0),
                anaHedef: kart.getAttribute('data-ana-hedef') === '1',
                siraNo: idx,
                atlandi: false
            };
        });

        htBaslangicToplam = htKuyruk.length;
        htTamamlananSayi = 0;
        htErtelenenSayi = 0;
        htAtlananSayi = 0;
        htSilinenSayi = 0;
        htTemizlenenSayi = 0;

        htKuyruguSirala(htSiralamaModu);
        htArayuzuGuncelle();
        modal.hidden = false;
    }

    document.addEventListener('click', function(e) {
        var kurbagaBtn = e.target.closest ? e.target.closest('[data-kurbaga-sec]') : null;
        if (kurbagaBtn) {
            var gId = kurbagaBtn.getAttribute('data-kurbaga-sec') || '';
            if (!gId) return;
            var kFd = new FormData();
            kFd.append('islem', 'gorev_kurbaga_sec');
            kFd.append('gorev_id', gId);

            ajaxIstekGonder(kFd, kurbagaBtn).then(function(data) {
                if (!data || !data.basarili) return;
                document.querySelectorAll('[data-gorev-kart]').forEach(function(k) {
                    var buMu = (k.getAttribute('data-gorev-kart') === data.gorev_id) && Boolean(data.ana_hedef);
                    k.setAttribute('data-ana-hedef', buMu ? '1' : '0');
                    k.classList.toggle('gorev-kart-kurbaga', buMu);
                    var etiket = k.querySelector('[data-kurbaga-etiket]');
                    if (etiket) etiket.hidden = !buMu;
                    var btn = k.querySelector('[data-kurbaga-sec]');
                    if (btn) {
                        btn.classList.toggle('aktif', buMu);
                        btn.textContent = buMu ? 'Ana Hedef ✓' : 'Ana Hedef Yap';
                    }
                });
                if (data.ana_hedef) {
                    var aktifListe = document.getElementById('aktifGorevListe');
                    var secilenKart = document.querySelector('[data-gorev-kart="' + data.gorev_id + '"]');
                    if (aktifListe && secilenKart && secilenKart.parentNode === aktifListe) {
                        aktifListe.insertBefore(secilenKart, aktifListe.firstChild);
                    }
                }
                matrisGorunumunuYenile();
            });
            return;
        }

        var odakAcBtn = e.target.closest ? e.target.closest('[data-super-odak-ac]') : null;
        if (odakAcBtn) {
            var hedefOdakId = odakAcBtn.getAttribute('data-super-odak-ac') || '';
            var kart = odakAcBtn.closest('[data-gorev-kart]') || (hedefOdakId ? document.querySelector('[data-gorev-kart="' + hedefOdakId + '"]') : null);
            if (kart) superOdakModaliniGoster(kart);
            return;
        }

        var sekmeBtn = e.target.closest ? e.target.closest('[data-rutin-sekme]') : null;
        if (sekmeBtn) {
            rutinSekmesiGec(sekmeBtn.getAttribute('data-rutin-sekme') || 'iyi');
            return;
        }

        var gorunumBtn = e.target.closest ? e.target.closest('[data-gorunum-sec]') : null;
        if (gorunumBtn) {
            gorevGorunumUygula(gorunumBtn.getAttribute('data-gorunum-sec') || 'liste', true);
            return;
        }

        if (e.target.closest && e.target.closest('[data-kapanis-kapat]')) {
            var kForm = e.target.closest('.kapanis-notu-kutu');
            if (kForm) kForm.hidden = true;
            return;
        }

        if (e.target.closest && e.target.closest('#rastgeleGorevBtn')) {
            rastgeleSuperOdakSec('');
            return;
        }

        if (e.target.closest && e.target.closest('#hizliTemizlikBtn')) {
            hizliTemizlikModunuAc();
            return;
        }

        var htSiraBtn = e.target.closest ? e.target.closest('[data-ht-sira]') : null;
        if (htSiraBtn) {
            var yeniMod = htSiraBtn.getAttribute('data-ht-sira') || 'kolaydan_zora';
            htKuyruk.forEach(function(o) { o.atlandi = false; });
            htKuyruguSirala(yeniMod);
            htArayuzuGuncelle();
            return;
        }

        if (e.target.closest && e.target.closest('#htTamamlaBtn')) {
            if (htKuyruk.length === 0) return;
            var htAktif = htKuyruk[0];
            var htTBtn = document.getElementById('htTamamlaBtn');
            var htTFd = new FormData();
            htTFd.append('islem', 'gorev_tamamla');
            htTFd.append('gorev_id', htAktif.id);

            ajaxIstekGonder(htTFd, htTBtn).then(function(data) {
                if (!data || !data.basarili) return;
                var hedefKart = document.querySelector('[data-gorev-kart="' + htAktif.id + '"]');
                if (hedefKart) {
                    gorevKartiGuncelle(hedefKart, data);
                }
                if (data.ana_hedef) {
                    gorevKapanisNotunuGoster(data.gorev_baslik || '', data.ozet);
                }
                htKuyruk.shift();
                htTamamlananSayi += 1;
                htTemizlenenSayi += 1;
                htArayuzuGuncelle();
            });
            return;
        }

        if (e.target.closest && e.target.closest('#htErteleBtn')) {
            if (htKuyruk.length === 0) return;
            var htEAktif = htKuyruk[0];
            var htEBtn = document.getElementById('htErteleBtn');
            var htEFd = new FormData();
            htEFd.append('islem', 'gorev_ertele');
            htEFd.append('gorev_id', htEAktif.id);

            ajaxIstekGonder(htEFd, htEBtn).then(function(data) {
                if (!data || !data.basarili) return;
                var hedefKart = document.querySelector('[data-gorev-kart="' + htEAktif.id + '"]');
                if (hedefKart) {
                    htKartTarihiniGuncelle(hedefKart, data.hedef_tarih || '', data.hedef_tarih_tr || '');
                }
                htKuyruk.shift();
                htErtelenenSayi += 1;
                htTemizlenenSayi += 1;
                htArayuzuGuncelle();
            });
            return;
        }

        if (e.target.closest && e.target.closest('#htAtlaBtn')) {
            if (htKuyruk.length === 0) return;
            var atlanan = htKuyruk.shift();
            if (htKuyruk.length > 0 && !atlanan.atlandi) {
                atlanan.atlandi = true;
                htKuyruk.push(atlanan);
            } else {
                htAtlananSayi += 1;
            }
            htArayuzuGuncelle();
            return;
        }

        if (e.target.closest && e.target.closest('#htSilBtn')) {
            if (htKuyruk.length === 0) return;
            var htSAktif = htKuyruk[0];
            var htSBtn = document.getElementById('htSilBtn');
            var htSFd = new FormData();
            htSFd.append('islem', 'gorev_sil');
            htSFd.append('gorev_id', htSAktif.id);

            ajaxIstekGonder(htSFd, htSBtn).then(function(data) {
                if (!data || !data.basarili) return;
                var hedefKart = document.querySelector('[data-gorev-kart="' + htSAktif.id + '"]');
                if (hedefKart) {
                    kartiYumusakSil(hedefKart, function() {
                        gorevBosMesajiGuncelle();
                        matrisGorunumunuYenile();
                    });
                }
                htKuyruk.shift();
                htSilinenSayi += 1;
                htTemizlenenSayi += 1;
                htArayuzuGuncelle();
            });
            return;
        }

        if (e.target.closest && e.target.closest('#superOdakBaskaBtn')) {
            rastgeleSuperOdakSec(aktifSuperOdakGorevId);
            return;
        }

        if (e.target.closest && e.target.closest('#superOdakTamamlaBtn')) {
            if (!aktifSuperOdakGorevId) return;
            var tBtn = document.getElementById('superOdakTamamlaBtn');
            var tFd = new FormData();
            tFd.append('islem', 'gorev_durum');
            tFd.append('gorev_id', aktifSuperOdakGorevId);
            tFd.append('yeni_durum', 'Tamamlandı');

            ajaxIstekGonder(tFd, tBtn).then(function(data) {
                if (!data || !data.basarili) return;
                var hedefKart = document.querySelector('[data-gorev-kart="' + aktifSuperOdakGorevId + '"]');
                if (hedefKart) {
                    gorevKartiGuncelle(hedefKart, data);
                }
                if (data.ana_hedef) {
                    gorevKapanisNotunuGoster(data.gorev_baslik || '', data.ozet);
                }
                modallariKapat();
            });
            return;
        }

        if (e.target.closest && e.target.closest('#ayarTemaBtn')) {
            if (typeof window.qbTemaDegistir === 'function') {
                window.qbTemaDegistir();
            }
            return;
        }

        if (e.target.closest && e.target.closest('#ayarSesBtn')) {
            if (typeof window.qbSesDegistir === 'function') {
                window.qbSesDegistir();
            }
            return;
        }

        var saatHapBtn = e.target.closest ? e.target.closest('[data-saat-hap]') : null;
        if (saatHapBtn) {
            var seciliSaat = saatHapBtn.getAttribute('data-saat-hap') || '0';
            var gizliSaat = document.getElementById('gunSifirlamaSaatiInput');
            if (gizliSaat) gizliSaat.value = seciliSaat;
            document.querySelectorAll('[data-saat-hap]').forEach(function(btn) {
                var aktif = (btn === saatHapBtn);
                btn.classList.toggle('secili', aktif);
                btn.setAttribute('aria-checked', aktif ? 'true' : 'false');
            });
            return;
        }

        var rutinModalAc = e.target.closest ? e.target.closest('[data-rutin-modal-ac]') : null;
        if (rutinModalAc) {
            var rModal = document.getElementById('rutinEkleModal');
            var rForm = document.getElementById('rutinEkleForm');
            var rUyari = document.getElementById('rutinModalUyari');
            var rBaslik = document.getElementById('rutinModalBaslik');
            if (!rModal || !rForm) return;
            rForm.reset();
            rutinIkonPopoverKapat();
            var gelismisDetay = document.getElementById('rutinGelismisDetay');
            if (gelismisDetay) gelismisDetay.open = false;
            var modalGovde = rModal.querySelector('.rutin-modal-govde');
            if (modalGovde) modalGovde.scrollTop = 0;
            var varsayilanTur = rutinModalAc.getAttribute('data-modal-varsayilan-tur') || 'iyi';
            var turRadio = rForm.querySelector('input[name="kayit_turu"][value="' + varsayilanTur + '"]');
            if (turRadio) turRadio.checked = true;
            rutinModalTurGuncelle(varsayilanTur);
            if (rUyari) {
                rUyari.hidden = true;
                rUyari.textContent = '';
            }
            rModal.hidden = false;
            odaklaKaydirmadan(rBaslik);
            return;
        }

        var ikonTetikBtn = e.target.closest ? e.target.closest('#rutinIkonTetikBtn') : null;
        if (ikonTetikBtn) {
            e.stopPropagation();
            var ikonPop = document.getElementById('rutinIkonPopover');
            if (ikonPop && !ikonPop.hidden) {
                rutinIkonPopoverKapat();
            } else {
                rutinIkonPopoverAc(ikonTetikBtn);
            }
            return;
        }

        var ikonPopIcinde = e.target.closest ? e.target.closest('#rutinIkonPopover') : null;
        if (!ikonPopIcinde) {
            rutinIkonPopoverKapat();
        }

        var hizliOdakBtn = e.target.closest ? e.target.closest('[data-gorev-hizli-odakla]') : null;
        if (hizliOdakBtn) {
            hizliGorevKutusunaOdaklan();
            return;
        }

        var hizliTarihBtn = e.target.closest ? e.target.closest('[data-hizli-tarih]') : null;
        if (hizliTarihBtn) {
            var tarihDeger = hizliTarihBtn.getAttribute('data-hizli-tarih') || '';
            var tarihInput = document.getElementById('hizliHedefTarih');
            if (tarihInput && tarihDeger) {
                qbTarihDegeriniAyarla(tarihInput, tarihDeger);
            }
            hizliTarihButonlariniSenkronla(tarihDeger);
            return;
        }
        var acBtn = e.target.closest ? e.target.closest('[data-kanitla-ac]') : null;
        if (acBtn) {
            var modal = document.getElementById('kanitModal');
            var form = document.getElementById('kanitForm');
            var gIdInput = document.getElementById('kanitGorevId');
            var gAdi = document.getElementById('kanitModalGorevAdi');
            var kUyari = document.getElementById('kanitUyari');
            if (!modal || !form) return;

            form.reset();
            if (gIdInput) gIdInput.value = acBtn.getAttribute('data-kanitla-ac') || '';
            if (gAdi) gAdi.textContent = acBtn.getAttribute('data-gorev-baslik') || '';
            if (kUyari) {
                kUyari.hidden = true;
                kUyari.textContent = '';
            }
            modal.hidden = false;
            var notAlani = document.getElementById('kanitNotu');
            odaklaKaydirmadan(notAlani);
            return;
        }

        var gorBtn = e.target.closest ? e.target.closest('[data-kanit-goruntule]') : null;
        if (gorBtn) {
            var pModal = document.getElementById('kanitOnizlemeModal');
            var pGorev = document.getElementById('kanitOnizlemeGorev');
            var pNot = document.getElementById('kanitOnizlemeNot');
            var pSarmal = document.getElementById('kanitOnizlemeGorselSarmal');
            var pImg = document.getElementById('kanitOnizlemeImg');
            if (!pModal) return;

            var baslik = gorBtn.getAttribute('data-kanit-baslik') || '';
            var notMetni = gorBtn.getAttribute('data-kanit-notu') || '';
            var gorselYol = gorBtn.getAttribute('data-kanit-gorsel') || '';

            if (pGorev) pGorev.textContent = baslik;
            if (pNot) {
                if (notMetni !== '') {
                    pNot.textContent = notMetni;
                    pNot.hidden = false;
                } else {
                    pNot.textContent = '';
                    pNot.hidden = true;
                }
            }
            if (pSarmal && pImg) {
                if (gorselYol !== '') {
                    pImg.src = gorselYol;
                    pSarmal.hidden = false;
                } else {
                    pImg.src = '';
                    pSarmal.hidden = true;
                }
            }
            pModal.hidden = false;
            return;
        }

        if (e.target.closest && e.target.closest('[data-modal-kapat]')) {
            modallariKapat();
            return;
        }

        if (e.target.classList && e.target.classList.contains('qb-modal-arkaplan')) {
            modallariKapat();
        }
    });

    document.addEventListener('keydown', function(e) {
        if (e.key === 'Escape') {
            modallariKapat();
            alanMenuleriniKapat();
            takvimPopupKapat();
        }
    });

    // ---- 7) DUOLINGO TARZI ÇALIŞMA ALANI DEĞİŞTİRİCİ ----
    function alanMenuleriniKapat(haricWrap) {
        document.querySelectorAll('[data-alan-wrap]').forEach(function(wrap) {
            if (haricWrap && wrap === haricWrap) return;
            wrap.classList.remove('acik');
            var btn = wrap.querySelector('[data-alan-btn]');
            if (btn) btn.setAttribute('aria-expanded', 'false');
        });
    }

    document.addEventListener('click', function(e) {
        var alanBtn = e.target.closest ? e.target.closest('[data-alan-btn]') : null;
        if (alanBtn) {
            e.stopPropagation();
            var wrap = alanBtn.closest('[data-alan-wrap]');
            if (!wrap) return;

            var dahaWrap = document.getElementById('dahaFazlaWrap');
            var dahaBtn = document.getElementById('dahaFazlaBtn');
            if (dahaWrap) dahaWrap.classList.remove('acik');
            if (dahaBtn) dahaBtn.setAttribute('aria-expanded', 'false');

            alanMenuleriniKapat(wrap);
            var acik = wrap.classList.toggle('acik');
            alanBtn.setAttribute('aria-expanded', acik ? 'true' : 'false');
            return;
        }

        if (!e.target.closest || !e.target.closest('[data-alan-wrap]')) {
            alanMenuleriniKapat();
        }
    });
    function beklemeMetniFormatla(saniye) {
        var sn = Math.max(1, Math.floor(Number(saniye) || 0));
        if (sn >= 60) {
            var dk = Math.floor(sn / 60);
            var kalan = sn % 60;
            return kalan > 0 ? (dk + ' dk ' + kalan + ' sn') : (dk + ' dk');
        }
        return sn + ' sn';
    }

    // Aktif bekleme rozetlerini canlı geri say
    if (document.querySelector('.gorev-listesi') || document.querySelector('[data-gorev-bekleme]')) {
        setInterval(function() {
            document.querySelectorAll('[data-gorev-bekleme]').forEach(function(rozet) {
                if (rozet.hidden) return;
                var kalan = Number(rozet.getAttribute('data-gorev-bekleme') || 0);
                if (kalan <= 1) {
                    rozet.setAttribute('data-gorev-bekleme', '0');
                    rozet.hidden = true;
                    return;
                }
                kalan -= 1;
                rozet.setAttribute('data-gorev-bekleme', String(kalan));
                var sureSpan = rozet.querySelector('[data-bekleme-sure]');
                if (sureSpan) {
                    sureSpan.textContent = beklemeMetniFormatla(kalan);
                }
            });
        }, 1000);
    }

    // Tamamlananları alta katlama butonu
    var katlamaBtn = document.getElementById('tamamlananKatlamaBtn');
    var katlamaListe = document.getElementById('tamamlananGorevListe');
    if (katlamaBtn && katlamaListe) {
        katlamaBtn.addEventListener('click', function() {
            var acilacak = katlamaListe.hidden;
            katlamaListe.hidden = !acilacak;
            katlamaBtn.classList.toggle('acik', acilacak);
            katlamaBtn.setAttribute('aria-expanded', acilacak ? 'true' : 'false');
        });
    }
    // ---- 8) GÖREVLER SAYFASI KOMPAKT ARAMA, FİLTRE ÇEKMECESİ & KART AÇ/KAPAT ----
    var aramaToggleBtn = document.getElementById('aramaToggleBtn');
    var kompaktAramaAlan = document.getElementById('kompaktAramaAlan');
    var kompaktAramaInput = document.getElementById('kompaktAramaInput');
    if (aramaToggleBtn && kompaktAramaAlan) {
        aramaToggleBtn.addEventListener('click', function() {
            var acik = kompaktAramaAlan.classList.toggle('acik');
            aramaToggleBtn.classList.toggle('aktif', acik);
            aramaToggleBtn.setAttribute('aria-expanded', acik ? 'true' : 'false');
            if (acik && kompaktAramaInput) {
                setTimeout(function() { odaklaKaydirmadan(kompaktAramaInput); }, 60);
            }
        });
    }

    var filtreToggleBtn = document.getElementById('filtreToggleBtn');
    var filtreCekmece = document.getElementById('gorevFiltreCekmece');
    if (filtreToggleBtn && filtreCekmece) {
        filtreToggleBtn.addEventListener('click', function() {
            var acilacak = filtreCekmece.hidden;
            filtreCekmece.hidden = !acilacak;
            filtreToggleBtn.setAttribute('aria-expanded', acilacak ? 'true' : 'false');
        });
    }

    document.addEventListener('click', function(e) {
        var ozetSatir = e.target.closest ? e.target.closest('[data-gorev-karti-ac]') : null;
        if (!ozetSatir) return;
        if (e.target.closest('form, button, a, select, input, option, label')) return;
        var kart = ozetSatir.closest('[data-gorev-kart]');
        if (kart) {
            kart.classList.toggle('acik');
        }
    });

    var hizliTarihGirdi = document.getElementById('hizliHedefTarih');
    if (hizliTarihGirdi) {
        hizliTarihGirdi.addEventListener('change', function() {
            hizliTarihButonlariniSenkronla(hizliTarihGirdi.value);
        });
    }

    if (window.location.hash === '#hizli-ekle' && document.getElementById('hizli-ekle')) {
        setTimeout(hizliGorevKutusunaOdaklan, 80);
    }

    // ---- 8B) SESLİ GÖREV EKLEME (WEB SPEECH API) ----
    var sesliGorevBtn = document.getElementById('sesliGorevBtn');
    var hizliGorevInput = document.getElementById('hizliGorevInput');
    var hizliEkleForm = document.getElementById('hizli-ekle');
    if (sesliGorevBtn && hizliGorevInput) {
        var SpeechRecognitionApi = window.SpeechRecognition || window.webkitSpeechRecognition;
        var sesTanima = null;
        var sesDinliyorMu = false;
        var sesBaslangicMetin = '';
        var varsayilanPlaceholder = hizliGorevInput.getAttribute('placeholder') || 'Görev ekle...';

        function sesDinlemeDurumuAyarla(aktif) {
            sesDinliyorMu = Boolean(aktif);
            sesliGorevBtn.classList.toggle('dinliyor', sesDinliyorMu);
            sesliGorevBtn.setAttribute('aria-pressed', sesDinliyorMu ? 'true' : 'false');
            sesliGorevBtn.title = sesDinliyorMu ? 'Dinlemeyi durdur' : 'Sesle görev yazdır';
            hizliGorevInput.placeholder = sesDinliyorMu ? 'Dinleniyor... Konuşabilirsiniz' : varsayilanPlaceholder;
        }

        sesliGorevBtn.addEventListener('click', function() {
            if (!SpeechRecognitionApi) {
                toastGoster('Tarayıcınız sesli görev ekleme özelliğini desteklemiyor. Chrome veya Edge tarayıcısını deneyebilirsiniz.', 'bilgi');
                return;
            }

            if (sesDinliyorMu && sesTanima) {
                try { sesTanima.stop(); } catch (err) {}
                return;
            }

            if (!sesTanima) {
                sesTanima = new SpeechRecognitionApi();
                sesTanima.lang = 'tr-TR';
                sesTanima.interimResults = true;
                sesTanima.continuous = false;

                sesTanima.onstart = function() {
                    sesBaslangicMetin = hizliGorevInput.value.trim();
                    sesDinlemeDurumuAyarla(true);
                };

                sesTanima.onresult = function(event) {
                    var birlesen = '';
                    for (var i = 0; i < event.results.length; i++) {
                        birlesen += event.results[i][0].transcript;
                    }
                    var temiz = birlesen.replace(/\s+/g, ' ').trim();
                    var yeniDeger = sesBaslangicMetin ? (sesBaslangicMetin + (temiz ? ' ' + temiz : '')) : temiz;
                    if (yeniDeger.length > 150) {
                        yeniDeger = yeniDeger.slice(0, 150);
                    }
                    hizliGorevInput.value = yeniDeger;
                };

                sesTanima.onerror = function(event) {
                    var hataKod = event && event.error ? event.error : '';
                    if (hataKod === 'not-allowed' || hataKod === 'service-not-allowed') {
                        toastGoster('Mikrofon izni reddedildi. Tarayıcı ayarlarından mikrofon erişimine izin verin.', 'hata');
                    } else if (hataKod === 'audio-capture') {
                        toastGoster('Kullanılabilir bir mikrofon bulunamadı.', 'hata');
                    } else if (hataKod === 'no-speech') {
                        toastGoster('Ses algılanamadı, tekrar deneyebilirsiniz.', 'bilgi');
                    } else if (hataKod && hataKod !== 'aborted') {
                        toastGoster('Ses tanıma sırasında bir sorun oluştu (' + hataKod + ').', 'hata');
                    }
                    sesDinlemeDurumuAyarla(false);
                };

                sesTanima.onend = function() {
                    sesDinlemeDurumuAyarla(false);
                    odaklaKaydirmadan(hizliGorevInput);
                    try {
                        var uzunluk = hizliGorevInput.value.length;
                        hizliGorevInput.setSelectionRange(uzunluk, uzunluk);
                    } catch (err) {}
                };
            }

            try {
                sesTanima.start();
            } catch (err) {
                sesDinlemeDurumuAyarla(false);
                toastGoster('Ses tanıma başlatılamadı. Lütfen tekrar deneyin.', 'hata');
            }
        });

        if (hizliEkleForm) {
            hizliEkleForm.addEventListener('submit', function() {
                if (sesDinliyorMu && sesTanima) {
                    try { sesTanima.stop(); } catch (err) {}
                }
            });
        }
    }

    // ---- 9) ORTAK ÖZEL TAKVİM SEÇİCİ (qb-datepicker) ----
    var TR_AYLAR = [
        'Ocak', 'Şubat', 'Mart', 'Nisan', 'Mayıs', 'Haziran',
        'Temmuz', 'Ağustos', 'Eylül', 'Ekim', 'Kasım', 'Aralık'
    ];
    var TR_GUNLER = ['Pt', 'Sa', 'Ça', 'Pe', 'Cu', 'Ct', 'Pa'];

    var takvimPopup = null;
    var aktifTarihInput = null;
    var aktifTarihTetik = null;
    var gorunenYil = new Date().getFullYear();
    var gorunenAy = new Date().getMonth();

    function tarihYmdParse(ymd) {
        if (!ymd || !/^\d{4}-\d{2}-\d{2}$/.test(ymd)) return null;
        var p = ymd.split('-');
        var y = Number(p[0]);
        var m = Number(p[1]) - 1;
        var d = Number(p[2]);
        var dt = new Date(y, m, d);
        if (dt.getFullYear() !== y || dt.getMonth() !== m || dt.getDate() !== d) return null;
        return dt;
    }

    function tarihYmdFormat(dt) {
        var y = dt.getFullYear();
        var m = String(dt.getMonth() + 1).padStart(2, '0');
        var d = String(dt.getDate()).padStart(2, '0');
        return y + '-' + m + '-' + d;
    }

    function tarihTrFormat(ymd) {
        var dt = tarihYmdParse(ymd);
        if (!dt) return '';
        var d = String(dt.getDate()).padStart(2, '0');
        var m = String(dt.getMonth() + 1).padStart(2, '0');
        return d + '.' + m + '.' + dt.getFullYear();
    }

    function referansBugunYmd(inputEl) {
        var attr = inputEl ? (inputEl.getAttribute('data-bugun') || '') : '';
        if (tarihYmdParse(attr)) return attr;
        return tarihYmdFormat(new Date());
    }

    function qbTarihDegeriniAyarla(inputEl, yeniDeger) {
        if (!inputEl) return;
        var temiz = tarihYmdParse(yeniDeger) ? yeniDeger : '';
        inputEl.value = temiz;

        var sarmal = inputEl.closest('[data-qb-datepicker]');
        if (sarmal) {
            var tetik = sarmal.querySelector('[data-qb-tarih-tetik]');
            var etiket = sarmal.querySelector('[data-qb-tarih-etiket]');
            var placeholder = inputEl.getAttribute('data-placeholder') || 'Tarih Seç';
            var trMetin = tarihTrFormat(temiz);
            if (etiket) {
                etiket.textContent = trMetin || placeholder;
            }
            if (tetik) {
                tetik.classList.toggle('bos', !trMetin);
            }
        }

        inputEl.dispatchEvent(new Event('change', { bubbles: true }));
    }
    window.qbTarihDegeriniAyarla = qbTarihDegeriniAyarla;

    function takvimPopupKapat() {
        if (takvimPopup) {
            takvimPopup.hidden = true;
        }
        if (aktifTarihTetik) {
            aktifTarihTetik.setAttribute('aria-expanded', 'false');
        }
        aktifTarihInput = null;
        aktifTarihTetik = null;
    }

    function takvimPopupKonumla() {
        if (!takvimPopup || takvimPopup.hidden || !aktifTarihTetik) return;
        if (!tetikleyiciGorunurMu(aktifTarihTetik)) {
            takvimPopupKapat();
            return;
        }
        var rect = aktifTarihTetik.getBoundingClientRect();
        var pw = takvimPopup.offsetWidth || 292;
        var ph = takvimPopup.offsetHeight || 330;
        var margin = 8;

        var left = rect.left;
        if (left + pw > window.innerWidth - margin) {
            left = Math.max(margin, window.innerWidth - pw - margin);
        }
        if (left < margin) left = margin;

        var top = rect.bottom + 6;
        if (top + ph > window.innerHeight - margin && rect.top - ph - 6 >= margin) {
            top = rect.top - ph - 6;
        }

        takvimPopup.style.left = Math.round(left) + 'px';
        takvimPopup.style.top = Math.round(top) + 'px';
    }

    function takvimGunleriniCiz() {
        if (!takvimPopup || !aktifTarihInput) return;

        var ayAdEl = takvimPopup.querySelector('[data-qb-takvim-ay]');
        var yilSecEl = takvimPopup.querySelector('[data-qb-takvim-yil]');
        var izgarEl = takvimPopup.querySelector('[data-qb-takvim-izgara]');
        if (!ayAdEl || !yilSecEl || !izgarEl) return;

        ayAdEl.textContent = TR_AYLAR[gorunenAy];

        var buYil = new Date().getFullYear();
        var minYil = Math.min(buYil - 3, gorunenYil - 1);
        var maxYil = Math.max(buYil + 10, gorunenYil + 1);
        yilSecEl.innerHTML = '';
        for (var y = minYil; y <= maxYil; y++) {
            var opt = document.createElement('option');
            opt.value = String(y);
            opt.textContent = String(y);
            if (y === gorunenYil) opt.selected = true;
            yilSecEl.appendChild(opt);
        }

        var seciliYmd = aktifTarihInput.value || '';
        var bugunYmd = referansBugunYmd(aktifTarihInput);

        var ilkGun = new Date(gorunenYil, gorunenAy, 1);
        var ilkHaftaGunu = (ilkGun.getDay() + 6) % 7; // Pazartesi=0 .. Pazar=6
        var baslangic = new Date(gorunenYil, gorunenAy, 1 - ilkHaftaGunu);

        izgarEl.innerHTML = '';
        for (var i = 0; i < 42; i++) {
            var hucreTarih = new Date(baslangic.getFullYear(), baslangic.getMonth(), baslangic.getDate() + i);
            var hucreYmd = tarihYmdFormat(hucreTarih);
            var buAyMi = (hucreTarih.getMonth() === gorunenAy);

            var btn = document.createElement('button');
            btn.type = 'button';
            btn.className = 'qb-takvim-gun';
            if (!buAyMi) btn.classList.add('qb-gun-komsu');
            if (hucreYmd === bugunYmd) btn.classList.add('qb-gun-bugun');
            if (hucreYmd === seciliYmd) btn.classList.add('qb-gun-secili');
            btn.setAttribute('data-qb-gun', hucreYmd);
            btn.textContent = String(hucreTarih.getDate());
            izgarEl.appendChild(btn);
        }
    }

    function takvimPopupOlustur() {
        if (takvimPopup) return takvimPopup;

        var el = document.createElement('div');
        el.className = 'qb-takvim-popup';
        el.setAttribute('role', 'dialog');
        el.setAttribute('aria-label', 'Tarih Seçici');
        el.hidden = true;

        var baslikHtml =
            '<div class="qb-takvim-ust">' +
                '<button type="button" class="qb-takvim-nav" data-qb-ay-degis="-1" aria-label="Önceki Ay">‹</button>' +
                '<div class="qb-takvim-ay-yil">' +
                    '<span class="qb-takvim-ay-ad" data-qb-takvim-ay></span>' +
                    '<select class="qb-takvim-yil-sec" data-qb-takvim-yil aria-label="Yıl Seçimi"></select>' +
                '</div>' +
                '<button type="button" class="qb-takvim-nav" data-qb-ay-degis="1" aria-label="Sonraki Ay">›</button>' +
            '</div>';

        var gunBaslikHtml = '<div class="qb-takvim-hafta">' +
            TR_GUNLER.map(function(g) { return '<span>' + g + '</span>'; }).join('') +
            '</div>';

        var izgaraHtml = '<div class="qb-takvim-izgara" data-qb-takvim-izgara></div>';

        var kisayolHtml =
            '<div class="qb-takvim-kisayollar">' +
                '<button type="button" class="qb-takvim-kisayol" data-qb-kisayol="bugun">Bugün</button>' +
                '<button type="button" class="qb-takvim-kisayol" data-qb-kisayol="yarin">Yarın</button>' +
                '<button type="button" class="qb-takvim-kisayol" data-qb-kisayol="hafta">+1 Hafta</button>' +
                '<button type="button" class="qb-takvim-kisayol qb-kisayol-temizle" data-qb-kisayol="temizle">Temizle</button>' +
            '</div>';

        el.innerHTML = baslikHtml + gunBaslikHtml + izgaraHtml + kisayolHtml;
        document.body.appendChild(el);

        el.addEventListener('change', function(e) {
            if (e.target && e.target.hasAttribute('data-qb-takvim-yil')) {
                gorunenYil = Number(e.target.value || gorunenYil);
                takvimGunleriniCiz();
            }
        });

        el.addEventListener('click', function(e) {
            e.stopPropagation();

            var navBtn = e.target.closest('[data-qb-ay-degis]');
            if (navBtn) {
                var fark = Number(navBtn.getAttribute('data-qb-ay-degis') || 0);
                var yeniDt = new Date(gorunenYil, gorunenAy + fark, 1);
                gorunenYil = yeniDt.getFullYear();
                gorunenAy = yeniDt.getMonth();
                takvimGunleriniCiz();
                return;
            }

            var gunBtn = e.target.closest('[data-qb-gun]');
            if (gunBtn && aktifTarihInput) {
                var secilenYmd = gunBtn.getAttribute('data-qb-gun') || '';
                qbTarihDegeriniAyarla(aktifTarihInput, secilenYmd);
                takvimPopupKapat();
                return;
            }

            var kisayolBtn = e.target.closest('[data-qb-kisayol]');
            if (kisayolBtn && aktifTarihInput) {
                var tur = kisayolBtn.getAttribute('data-qb-kisayol');
                var ref = tarihYmdParse(referansBugunYmd(aktifTarihInput)) || new Date();
                var hedefYmd = '';
                if (tur === 'bugun') {
                    hedefYmd = tarihYmdFormat(ref);
                } else if (tur === 'yarin') {
                    hedefYmd = tarihYmdFormat(new Date(ref.getFullYear(), ref.getMonth(), ref.getDate() + 1));
                } else if (tur === 'hafta') {
                    hedefYmd = tarihYmdFormat(new Date(ref.getFullYear(), ref.getMonth(), ref.getDate() + 7));
                } else if (tur === 'temizle') {
                    hedefYmd = '';
                }
                qbTarihDegeriniAyarla(aktifTarihInput, hedefYmd);
                takvimPopupKapat();
            }
        });

        takvimPopup = el;
        return takvimPopup;
    }

    document.addEventListener('click', function(e) {
        var tetik = e.target.closest ? e.target.closest('[data-qb-tarih-tetik]') : null;
        if (tetik) {
            e.stopPropagation();
            var sarmal = tetik.closest('[data-qb-datepicker]');
            var inputEl = sarmal ? sarmal.querySelector('[data-qb-tarih-input]') : null;
            if (!inputEl) return;

            var aynisiAcik = (takvimPopup && !takvimPopup.hidden && aktifTarihInput === inputEl);
            takvimPopupKapat();
            if (aynisiAcik) return;

            aktifTarihInput = inputEl;
            aktifTarihTetik = tetik;
            var basDt = tarihYmdParse(inputEl.value) || tarihYmdParse(referansBugunYmd(inputEl)) || new Date();
            gorunenYil = basDt.getFullYear();
            gorunenAy = basDt.getMonth();

            var popup = takvimPopupOlustur();
            takvimGunleriniCiz();
            popup.hidden = false;
            tetik.setAttribute('aria-expanded', 'true');
            takvimPopupKonumla();
            return;
        }

        if (takvimPopup && !takvimPopup.hidden && (!e.target.closest || !e.target.closest('.qb-takvim-popup'))) {
            takvimPopupKapat();
        }
    });

    window.addEventListener('resize', function() {
        if (takvimPopup && !takvimPopup.hidden) {
            takvimPopupKonumla();
        }
    });

    window.addEventListener('scroll', function(e) {
        if (!takvimPopup || takvimPopup.hidden) return;
        if (e && e.target && takvimPopup.contains(e.target)) return;
        takvimPopupKonumla();
    }, true);

    // ---- 10) ALIŞKANLIK SEKMELERİ, MODAL TÜRÜ & EISENHOWER MATRİSİ ----
    function rutinSekmesiGec(sekme) {
        var iyiPanel = document.getElementById('iyiAliskanlikPanel');
        var birakmaPanel = document.getElementById('birakmaSayacPanel');
        if (!iyiPanel || !birakmaPanel) return;

        var secili = (sekme === 'birakma') ? 'birakma' : 'iyi';
        iyiPanel.hidden = (secili !== 'iyi');
        birakmaPanel.hidden = (secili !== 'birakma');
        document.querySelectorAll('[data-rutin-sekme]').forEach(function(btn) {
            var aktif = btn.getAttribute('data-rutin-sekme') === secili;
            btn.classList.toggle('aktif', aktif);
            btn.setAttribute('aria-selected', aktif ? 'true' : 'false');
        });
    }

    function rutinModalTurGuncelle(tur) {
        var rForm = document.getElementById('rutinEkleForm');
        if (!rForm) return;
        var birakmaMi = (tur === 'birakma');
        var iyiAlanlar = document.getElementById('rutinIyiAlanlar');
        var modalBaslik = document.getElementById('rutinEkleModalBaslik');
        var submitBtn = document.getElementById('rutinModalSubmitBtn');
        var baslikInput = document.getElementById('rutinModalBaslik');
        if (iyiAlanlar) iyiAlanlar.hidden = birakmaMi;
        if (modalBaslik) {
            modalBaslik.textContent = birakmaMi ? 'Yeni Bırakma Sayacı Ekle' : 'Yeni Alışkanlık Ekle';
        }
        if (submitBtn) {
            submitBtn.textContent = birakmaMi ? 'Sayacı Başlat' : 'Alışkanlığı Ekle';
        }
        if (baslikInput) {
            baslikInput.placeholder = birakmaMi
                ? 'Ör: Gece Geç Saat Atıştırma, Sosyal Medya...'
                : 'Ör: Her Gün 20 Sayfa Kitap Oku';
        }
        var hedefIkon = birakmaMi ? '🚫' : '📋';
        var ikonRadio = rForm.querySelector('input[name="ikon"][value="' + hedefIkon + '"]');
        if (ikonRadio) ikonRadio.checked = true;
        var seciliIkonSpan = document.getElementById('rutinSeciliIkonGosterge');
        if (seciliIkonSpan) seciliIkonSpan.textContent = hedefIkon;
        rutinIkonPopoverKapat();
    }

    document.addEventListener('change', function(e) {
        if (!e.target || !e.target.closest || !e.target.closest('#rutinEkleForm')) return;
        if (e.target.name === 'kayit_turu') {
            rutinModalTurGuncelle(e.target.value);
        } else if (e.target.name === 'ikon') {
            var seciliIkonSpan = document.getElementById('rutinSeciliIkonGosterge');
            if (seciliIkonSpan) seciliIkonSpan.textContent = e.target.value || '📋';
            rutinIkonPopoverKapat();
        }
    });

    function gorevGorunumUygula(gorunum, kaydet) {
        var matrisEl = document.getElementById('eisenhowerMatris');
        var listeEl = document.getElementById('gorevListeGorunumu');
        if (!matrisEl || !listeEl) return;

        var secili = (gorunum === 'matris') ? 'matris' : 'liste';
        if (secili === 'matris') {
            matrisGorunumunuYenile();
        }
        matrisEl.hidden = (secili !== 'matris');
        listeEl.hidden = (secili === 'matris');

        document.querySelectorAll('[data-gorunum-sec]').forEach(function(btn) {
            btn.classList.toggle('aktif', btn.getAttribute('data-gorunum-sec') === secili);
        });
        if (kaydet) {
            try { localStorage.setItem('qb_gorev_gorunum', secili); } catch (err) {}
        }
    }

    if (document.getElementById('eisenhowerMatris')) {
        var kayitliGorunum = 'liste';
        try {
            kayitliGorunum = localStorage.getItem('qb_gorev_gorunum') || 'liste';
        } catch (err) {}
        gorevGorunumUygula(kayitliGorunum, false);
    }

    // ---- 11) KÖŞE (?) BİLGİ POPOVER YÖNETİCİSİ ----
    var bilgiPopoverEl = null;
    var aktifBilgiBtn = null;

    function bilgiPopoverOlustur() {
        if (bilgiPopoverEl) return bilgiPopoverEl;
        var pop = document.createElement('div');
        pop.id = 'qbBilgiPopover';
        pop.className = 'qb-bilgi-popover';
        pop.setAttribute('role', 'dialog');
        pop.setAttribute('aria-label', 'Kurallar ve bilgi');
        pop.hidden = true;
        document.body.appendChild(pop);
        bilgiPopoverEl = pop;
        return pop;
    }

    function bilgiPopoverKapat() {
        if (bilgiPopoverEl) {
            bilgiPopoverEl.hidden = true;
        }
        if (aktifBilgiBtn) {
            aktifBilgiBtn.setAttribute('aria-expanded', 'false');
            aktifBilgiBtn = null;
        }
    }

    function bilgiPopoverKonumla() {
        if (!bilgiPopoverEl || bilgiPopoverEl.hidden || !aktifBilgiBtn) return;
        if (!tetikleyiciGorunurMu(aktifBilgiBtn)) {
            bilgiPopoverKapat();
            return;
        }
        var rect = aktifBilgiBtn.getBoundingClientRect();
        var popW = bilgiPopoverEl.offsetWidth || 300;
        var popH = bilgiPopoverEl.offsetHeight || 140;
        var margin = 12;

        var left = Math.min(window.innerWidth - popW - margin, Math.max(margin, rect.right - popW));
        var top = rect.bottom + 8;
        if (top + popH > window.innerHeight - margin && rect.top - popH - 8 >= margin) {
            top = rect.top - popH - 8;
        }

        bilgiPopoverEl.style.left = Math.round(left) + 'px';
        bilgiPopoverEl.style.top = Math.round(top) + 'px';
    }

    window.qbBilgiPopoverKapat = bilgiPopoverKapat;

    document.addEventListener('click', function(e) {
        var btn = e.target.closest ? e.target.closest('[data-qb-bilgi-btn]') : null;
        if (btn) {
            e.preventDefault();
            e.stopPropagation();

            var aynisiAcik = (bilgiPopoverEl && !bilgiPopoverEl.hidden && aktifBilgiBtn === btn);
            bilgiPopoverKapat();
            if (aynisiAcik) return;

            var kart = btn.closest('.qb-bilgi-kart');
            var kaynak = kart ? kart.querySelector('.qb-bilgi-kaynak') : null;
            if (!kaynak) return;

            var pop = bilgiPopoverOlustur();
            pop.innerHTML = kaynak.innerHTML;
            pop.hidden = false;
            aktifBilgiBtn = btn;
            btn.setAttribute('aria-expanded', 'true');
            bilgiPopoverKonumla();
            return;
        }

        if (bilgiPopoverEl && !bilgiPopoverEl.hidden && (!e.target.closest || !e.target.closest('#qbBilgiPopover'))) {
            bilgiPopoverKapat();
        }
    });

    document.addEventListener('keydown', function(e) {
        if (e.key === 'Escape') {
            bilgiPopoverKapat();
        }
    });

    window.addEventListener('scroll', function(e) {
        if (!bilgiPopoverEl || bilgiPopoverEl.hidden) return;
        if (e && e.target && bilgiPopoverEl.contains(e.target)) return;
        bilgiPopoverKonumla();
    }, true);

    window.addEventListener('resize', function() {
        if (bilgiPopoverEl && !bilgiPopoverEl.hidden) {
            bilgiPopoverKonumla();
        }
    });
})();
