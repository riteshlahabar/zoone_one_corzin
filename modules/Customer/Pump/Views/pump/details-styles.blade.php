{{-- Page CSS for a petrol pump's page, from the design's details page. Scoped to #petrolPump. --}}
@push('styles')
    <style>
        @include('customer::store.about-css', ['scope' => '#petrolPump'])
        #petrolPump{padding-bottom:20px}
        #petrolPump section{padding:0}
        #petrolPump .hero{position:relative;display:flex;align-items:center;min-height:250px;padding:42px 48px;border-radius:28px;overflow:hidden;color:var(--white);background:radial-gradient(circle at 88% 20%,#7750c7 0,transparent 29%),linear-gradient(115deg,#111b50,#352078 70%,#4c2695);box-shadow:0 22px 55px rgba(34,25,90,.18)}
        #petrolPump .hero:after{content:"";position:absolute;width:360px;height:360px;right:5%;top:-100px;border:1px solid #ffffff25;border-radius:50%;box-shadow:0 0 0 42px #ffffff08,0 0 0 82px #ffffff06}
        #petrolPump .hero-copy{position:relative;z-index:2;max-width:min(700px,60%)}
        #petrolPump .eyebrow{font-size:11px;letter-spacing:1.7px;font-weight:850;color:#ffb14d}
        #petrolPump .eyebrow.dark{color:var(--orange)}
        #petrolPump .eyebrow.green{color:var(--green)}
        #petrolPump .hero h1{font-family:var(--font-display);font-size:clamp(36px,4vw,50px);line-height:1.08;letter-spacing:-2px;margin:12px 0}
        #petrolPump .hero p{font-size:16px;color:#d8d9eb;max-width:590px;line-height:1.65;margin:0}
        #petrolPump .hero-art{position:absolute;z-index:1;right:7%;bottom:18px;width:290px;height:210px}
        #petrolPump .hero-art img{width:100%;height:100%;object-fit:cover;border-radius:23px;border:5px solid #ffffff35;box-shadow:0 18px 38px #090d3044}

        #petrolPump .section{padding:42px 0 0}
        #petrolPump .cng-banner{display:flex;align-items:center;gap:15px;margin:0 0 22px;padding:17px 19px;border:1px solid #bcebd5;border-radius:18px;background:linear-gradient(105deg,#e8fff4,#f2fff9);box-shadow:0 8px 25px rgba(21,151,101,.07)}
        #petrolPump .cng-icon{display:grid;place-items:center;flex-shrink:0;width:48px;height:48px;border-radius:15px;background:#d4f7e7;color:#087d4e;font-size:24px}
        #petrolPump .cng-banner b{display:block;color:#087d4e;font-size:16px}
        #petrolPump .cng-banner small{display:block;color:#437160;font-size:11px;margin-top:3px}
        #petrolPump .available{margin-left:auto;padding:9px 13px;border-radius:30px;background:#0f7a51;color:var(--white);font-size:11px;font-weight:900;white-space:nowrap}
        #petrolPump .main-grid{display:grid;grid-template-columns:minmax(0,1.4fr) minmax(300px,.75fr);gap:25px;align-items:start}
        #petrolPump .gallery{display:grid;grid-template-columns:minmax(0,1fr) 112px;gap:13px}
        #petrolPump .gallery.single{grid-template-columns:1fr}
        #petrolPump .main-photo{height:420px;border-radius:25px;overflow:hidden;background:#f0eef7;box-shadow:0 15px 38px rgba(28,32,75,.1)}
        #petrolPump .main-photo img{width:100%;height:100%;object-fit:cover;transition:.35s}
        #petrolPump .main-photo:hover img{transform:scale(1.03)}
        #petrolPump .thumbs{display:flex;flex-direction:column;gap:10px;max-height:420px;overflow:auto}
        #petrolPump .thumbs button{flex:0 0 94px;padding:0;border:2px solid transparent;border-radius:15px;overflow:hidden;background:#eee;cursor:pointer}
        #petrolPump .thumbs button.active{border-color:var(--orange)}
        #petrolPump .thumbs img{width:100%;height:100%;object-fit:cover;display:block}
        #petrolPump .place-title-row{display:flex;align-items:center;gap:12px;margin:27px 0 8px}
        #petrolPump .place-title-row h2{font-family:var(--font-display);font-size:35px;line-height:1.15;letter-spacing:-1.2px;color:var(--navy);margin:0;overflow-wrap:anywhere}
        #petrolPump .place-type{color:var(--orange);font-size:11px;font-weight:850;letter-spacing:1.5px;text-transform:uppercase}
        #petrolPump .verified{margin-left:auto;padding:7px 10px;border-radius:30px;background:#e8f7f0;color:#16865c;font-size:10px;font-weight:850;white-space:nowrap}
        #petrolPump .meta{display:flex;gap:10px;flex-wrap:wrap;margin:12px 0}
        #petrolPump .meta span{padding:8px 11px;border:1px solid var(--line);border-radius:30px;background:var(--white);color:#68708a;font-size:11px}
        #petrolPump .meta .rating{color:#a96400;font-weight:850}
        #petrolPump .description{margin:16px 0 18px;font-size:14px;line-height:1.8;color:#68708a;overflow-wrap:anywhere}
        #petrolPump .chips{display:flex;gap:8px;flex-wrap:wrap}
        #petrolPump .chip{padding:8px 12px;border-radius:30px;background:#f0eaff;color:var(--purple);font-size:11px;font-weight:750}

        #petrolPump .action-card{position:sticky;top:var(--sticky-top);padding:22px;border:1px solid #e9e6f1;border-radius:21px;background:var(--white);box-shadow:var(--shadow)}
        #petrolPump .action-card h3{font-size:19px;color:var(--navy);margin:0 0 5px}
        #petrolPump .muted{font-size:12px;color:var(--muted);line-height:1.6;margin:0}
        #petrolPump .muted.centred{margin-top:15px;text-align:center}
        #petrolPump .status{display:flex;align-items:center;gap:8px;margin:18px 0;padding:12px;border-radius:12px;background:#eaf8f1;color:#16865c;font-size:12px;font-weight:800}
        #petrolPump .status i{flex-shrink:0;width:8px;height:8px;border-radius:50%;background:#20a46b}
        #petrolPump .status span{margin-left:auto;font-weight:600;text-align:right}
        #petrolPump .status.shut{background:#fbeaea;color:#a33}
        #petrolPump .status.shut i{background:#c44}
        #petrolPump .action{display:block;width:100%;margin-top:9px;padding:14px;border:1px solid transparent;border-radius:11px;font:inherit;font-size:13px;font-weight:850;text-align:center;cursor:pointer}
        #petrolPump .action.primary{background:var(--orange);color:var(--navy)}
        #petrolPump .action.secondary{background:#f0eaff;color:var(--purple)}
        #petrolPump .action.outline{background:var(--white);border-color:#ded7ef;color:var(--purple)}
        #petrolPump .contact-row{display:flex;gap:9px;margin-top:13px}
        #petrolPump .contact-row button{flex:1;min-width:0;padding:10px 5px;border:1px solid var(--line);border-radius:10px;background:var(--white);color:var(--navy);font:inherit;font-size:11px;font-weight:800;cursor:pointer}
        #petrolPump .contact-row .is-saved{color:#c93d5a;border-color:#f3c5d0}

        #petrolPump .section-head{display:flex;justify-content:space-between;align-items:end;gap:14px;margin-bottom:20px}
        #petrolPump .section-head h2{font-family:var(--font-display);font-size:28px;letter-spacing:-.8px;color:var(--navy);margin:7px 0}
        #petrolPump .section-head p{color:var(--muted);font-size:13px;margin:0}
        #petrolPump .section-head .more{color:var(--purple);font-size:13px;font-weight:800;white-space:nowrap}
        #petrolPump .updated-badge{display:inline-flex;align-items:center;gap:8px;padding:11px 14px;border:1px solid #ffd7a3;border-radius:12px;background:#fff4e5;color:#9a5200;font-size:12px;font-weight:850;white-space:nowrap;box-shadow:0 5px 16px rgba(245,130,0,.09)}
        #petrolPump .pulse{flex-shrink:0;width:8px;height:8px;border-radius:50%;background:var(--orange);box-shadow:0 0 0 4px #f5820020}
        #petrolPump .rate-grid{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:15px}
        #petrolPump .rate-card{padding:19px;border:1px solid var(--line);border-radius:19px;background:var(--white);box-shadow:0 8px 24px rgba(25,28,72,.045)}
        #petrolPump .rate-head{display:flex;align-items:center;gap:10px;margin-bottom:14px}
        #petrolPump .fuel-icon{display:grid;place-items:center;width:40px;height:40px;border-radius:13px;background:#fff2e4;color:#d96c00;font-size:20px}
        #petrolPump .rate-head b{display:block;color:var(--navy);font-size:15px}
        #petrolPump .rate-head small{font-size:10px;color:var(--muted)}
        #petrolPump .rate-line{display:flex;justify-content:space-between;align-items:center;gap:10px;padding:10px 0;border-top:1px solid #f0f0f5;font-size:12px;color:#69718a}
        #petrolPump .rate-line strong{font-size:16px;color:var(--navy)}
        #petrolPump .rate-line em{font-style:normal;font-size:10px;font-weight:600;color:var(--muted)}
        #petrolPump .rate-foot{margin-top:10px;font-size:10px;color:var(--muted)}
        #petrolPump .cng-rate{background:linear-gradient(120deg,#f0fff7,#fff);border-color:#cceedd}
        #petrolPump .cng-rate .fuel-icon{background:#dff8ea;color:#108452}

        #petrolPump .ev-panel{padding:22px;border:1px solid #cceedd;border-radius:22px;background:linear-gradient(135deg,#f0fff8,#f7fbff);box-shadow:0 10px 28px rgba(21,151,101,.07)}
        #petrolPump .ev-intro{display:flex;align-items:center;gap:14px;margin-bottom:18px}
        #petrolPump .ev-symbol{display:grid;place-items:center;flex-shrink:0;width:48px;height:48px;border-radius:15px;background:#d9f8e8;color:#0b8754;font-size:25px}
        #petrolPump .ev-intro h3{font-size:18px;color:var(--navy);margin:0 0 4px}
        #petrolPump .ev-intro p{font-size:12px;color:#5f716b;margin:0;line-height:1.6}
        #petrolPump .ev-chargers{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:13px}
        #petrolPump .ev-card{padding:17px;border:1px solid #dceee5;border-radius:17px;background:var(--white)}
        #petrolPump .ev-card-top{display:flex;justify-content:space-between;align-items:center;gap:6px;color:#557165;font-size:9px;font-weight:900;letter-spacing:.8px}
        #petrolPump .ev-card-top b{padding:5px 7px;border-radius:20px;background:#e7f8ef;color:#0f7a4c;font-size:8px}
        #petrolPump .ev-card-top .off{background:#f1f0f6;color:#68708a}
        #petrolPump .ev-power{margin:15px 0 2px;font-size:36px;line-height:1.15;font-weight:900;letter-spacing:-1.5px;color:#087d4e}
        #petrolPump .ev-power small{font-size:16px;letter-spacing:0}
        #petrolPump .ev-card>p{margin:0 0 13px;font-size:11px;color:#667a72}
        #petrolPump .ev-detail{display:flex;justify-content:space-between;gap:8px;margin-top:8px;padding:9px 0 0;border-top:1px solid #edf3ef;font-size:10px;color:#667a72}
        #petrolPump .ev-detail strong{color:var(--navy);text-align:right;overflow-wrap:anywhere}
        @include('customer::pump.details-tab-css')
    </style>
@endpush
