<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <link rel="icon" href="{{ asset('favicon.ico') }}" sizes="any">
    <link rel="icon" type="image/png" href="{{ asset('downloads/logo.png') }}">
    <link rel="apple-touch-icon" href="{{ asset('downloads/logo.png') }}">
    <title>@yield('title', 'RASA Ebooks')</title>
    <style>
        .chapter-row-actions{display:flex;align-items:center;gap:8px;white-space:nowrap}.chapter-row-actions form{margin:0}.chapter-row-actions button,.chapter-row-actions .button{padding:7px 10px;font-size:12px}.node-edit-card h2{margin:24px 0 8px;font-size:17px}
        :root{font-family:Arial,sans-serif;color:#243247;background:#f6f7f9;font-synthesis:none}
        *{box-sizing:border-box}body{margin:0}a{color:#174a78}.site-header{background:#001f3f;color:white;padding:16px max(24px,calc((100% - 1120px)/2));display:flex;justify-content:space-between;align-items:center;gap:20px}
        .site-header a{color:white;text-decoration:none;font-weight:700}.site-header nav{display:flex;gap:18px;align-items:center}.site-header form{margin:0}.site-header button{background:none;border:0;color:white;font:inherit;cursor:pointer}
        main{max-width:1120px;margin:36px auto;padding:0 24px 60px}.card{background:white;border:1px solid #e0e5eb;border-radius:10px;padding:24px;margin:18px 0;box-shadow:0 6px 20px #001f3f0b}
        h1,h2,h3{color:#001f3f}h1{font-size:30px;margin:0 0 18px}h2{font-size:22px;margin-top:0}label{display:block;font-weight:700;margin:14px 0 6px}input,textarea,select{width:100%;padding:11px 12px;border:1px solid #bac4d0;border-radius:5px;font:inherit}textarea{min-height:130px}button,.button{display:inline-block;background:#001f3f;color:white;border:0;border-radius:5px;padding:10px 15px;font:inherit;font-weight:700;cursor:pointer;text-decoration:none}
        button.secondary,.button.secondary{background:#e9edf2;color:#001f3f}.row{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:16px}.actions{display:flex;gap:10px;align-items:center;flex-wrap:wrap;margin-top:16px}.muted{color:#637184}.alert{padding:12px 15px;border-radius:5px;background:#edf7ed;color:#235b2b;margin:12px 0}.alert.error{background:#fdeeee;border:1px solid #f2b8b5;color:#8e1c1c}.alert.error ul{margin:6px 0 0;padding-left:20px}.error{color:#a32222;font-size:14px}.badge{display:inline-block;padding:4px 8px;background:#f1ead4;color:#614b16;border-radius:99px;font-size:12px;font-weight:700}
        .contributor-group{margin:14px 0 0;padding:0;border:0;border-radius:0;background:transparent}.contributor-group legend{padding:0;margin:0 0 10px;color:#10294f;font-size:13px;font-weight:700}.contributor-card{padding:8px 0 16px;margin:0 0 12px;border:0;border-bottom:1px solid #edf2f9;border-radius:0;background:transparent}.contributor-corresponding{display:flex;align-items:flex-end;padding-bottom:6px}.contributor-corresponding label,.inline-option{display:inline-flex;align-items:center;gap:8px;margin:0;cursor:pointer;font-weight:600;width:auto}.contributor-corresponding input[type="checkbox"],.inline-option input[type="checkbox"]{width:auto;height:auto;padding:0;margin:0;accent-color:#1760dc}
        .optional-fields-group{margin:16px 0 0;padding:14px 0 0;border:0;border-top:1px solid #edf2f9;border-radius:0;background:transparent}.optional-fields-group>summary{cursor:pointer;font-weight:700;color:#174a78;font-size:14px;user-select:none}.optional-fields-group[open]>summary{margin-bottom:12px}.contributor-card .optional-fields-group{margin:10px 0 0;padding:8px 0 0;border-top:0}
        .wp-editor-grid{display:grid;grid-template-columns:minmax(0,1fr) 320px;gap:20px;align-items:start}.wp-editor-main{display:grid;gap:14px;min-width:0}.wp-editor-sidebar{display:grid;gap:14px;min-width:0}.wp-title-input{font-size:20px;font-weight:700;padding:12px 14px;border:1px solid #cbd7e9;border-radius:8px;background:#fff;color:#10294f}.wp-permalink-bar{display:flex;flex-wrap:wrap;align-items:center;gap:6px;padding:8px 12px;border:1px solid #dbe4f3;border-radius:8px;background:#f8faff;font-size:13px;color:#405a80}.wp-permalink-bar input{width:auto;flex:1 1 180px;min-width:140px;height:32px;padding:4px 9px;font-size:13px}.wp-subtitle-input{padding:10px 14px;border:1px solid #cbd7e9;border-radius:8px;background:#fff;font-size:15px}.wp-metabox{background:#fff;border:1px solid #dbe4f3;border-radius:10px;box-shadow:0 4px 14px #17386a08;overflow:hidden}.wp-metabox-head{padding:11px 15px;border-bottom:1px solid #e6ecf5;background:#f8faff;font-size:14px;font-weight:700;color:#10294f}.wp-metabox-body{padding:14px 15px}.wp-metabox-body label:first-child{margin-top:0}.wp-publish-top{display:flex;gap:8px;flex-wrap:wrap;align-items:center;justify-content:space-between;margin-bottom:12px}.wp-publish-meta{display:grid;gap:8px;padding:10px 0;border-top:1px solid #eef2f8;border-bottom:1px solid #eef2f8;font-size:13px;color:#405a80}.wp-publish-actions{display:flex;gap:8px;flex-wrap:wrap;align-items:center;justify-content:space-between;margin-top:12px}.wp-publish-actions .button-primary-submit{width:100%;background:#1760dc}.wp-file-box{padding:12px;border:1px dashed #9bb6df;border-radius:8px;background:#fbfcff}.wp-file-box input[type="file"]{padding:7px;font-size:13px;background:#fff}
        @media(max-width:960px){.wp-editor-grid{grid-template-columns:1fr}}
        table{width:100%;border-collapse:collapse}.table-scroll{width:100%;overflow-x:auto;-webkit-overflow-scrolling:touch}.table-scroll table:not(.chapter-content-table){min-width:560px}th,td{text-align:left;padding:11px 9px;border-bottom:1px solid #e3e7ed;vertical-align:top}th{color:#001f3f}.node{margin:20px 0 20px 18px;padding:18px;border-left:3px solid #d4af37;background:#fff}.node h3{margin-top:0}.reader-content{font:17px/1.8 Georgia,serif}.reader-content img{max-width:100%;height:auto}.reader-content table{display:block;overflow-x:auto}
        .admin-shell{display:grid;grid-template-columns:220px minmax(0,1fr);max-width:1280px;margin:0 auto;padding:24px;gap:24px;align-items:start}.admin-sidebar{position:sticky;top:24px;padding:20px 14px;background:#fff;border:1px solid #e0e5eb;border-radius:10px;box-shadow:0 6px 20px #001f3f0b}.sidebar-heading{padding:0 10px 18px;border-bottom:1px solid #e3e7ed}.sidebar-heading span{display:block;color:#637184;font-size:11px;font-weight:700;letter-spacing:.1em}.sidebar-heading strong{display:block;margin-top:5px;color:#001f3f;font-size:20px}.sidebar-nav{display:grid;gap:6px;padding:14px 0}.sidebar-nav a{padding:10px;border-radius:5px;color:#243247;text-decoration:none;font-weight:700}.sidebar-nav a:hover,.sidebar-nav a[aria-current="page"]{background:#edf1f5;color:#001f3f}.sidebar-signout{width:100%;text-align:left;background:#001f3f}.admin-main{min-width:0;max-width:none;margin:0;padding:16px 0 60px}
        .book-cover-preview{display:block;width:160px;height:220px;object-fit:cover;border:1px solid #e0e5eb;border-radius:5px}
        .admin-ui{background:#f4f7fc;color:#12294e}.admin-ui .site-header{height:64px;padding:0 24px;background:#062552;box-shadow:0 2px 10px #00163820;position:relative;z-index:2}.admin-brand{display:flex;align-items:center;gap:12px;color:#fff;text-decoration:none;font-weight:700;font-size:20px;white-space:nowrap}.admin-brand svg{width:34px;height:34px}.admin-brand-divider{height:28px;border-left:1px solid #ffffff50;margin:0 3px}.admin-brand small{font-size:15px;font-weight:400}.admin-top-search{position:relative;width:min(430px,38vw);margin-left:auto;margin-right:auto}.admin-top-search svg{position:absolute;left:14px;top:50%;transform:translateY(-50%);color:#51688c;width:19px;height:19px}.admin-top-search input{height:40px;padding:0 16px 0 42px;border:1px solid #d5deef;border-radius:12px;background:#fff;color:#12294e}.admin-top-search input::placeholder{color:#7d8ba5}.admin-top-actions{display:flex;align-items:center;gap:24px}.admin-notification{position:relative;display:grid;place-items:center;width:34px;height:38px;color:#fff}.admin-notification svg{width:23px;height:23px}.admin-notification span{position:absolute;right:1px;top:3px;width:10px;height:10px;border-radius:50%;background:#ff5265;border:1px solid #062552}.admin-profile{display:flex;align-items:center;gap:10px;color:#fff;text-decoration:none;font-weight:700}.admin-avatar{display:grid;place-items:center;width:38px;height:38px;border-radius:50%;background:#2670eb;font-weight:700}.admin-profile-caret{font-size:13px;color:#dbe7ff}
        .admin-shell{grid-template-columns:255px minmax(0,1fr);gap:0;max-width:none;min-height:calc(100vh - 64px);padding:0;align-items:stretch}.admin-sidebar{position:sticky;align-self:start;top:0;display:flex;flex-direction:column;height:100vh;min-height:100vh;overflow-x:hidden;overflow-y:auto;padding:20px 14px 14px;background:linear-gradient(180deg,#062861 0%,#041d4a 65%,#031538 100%);border:0;border-radius:0;box-shadow:none;color:#fff}.admin-sidebar:after{display:none}.sidebar-brand{display:flex;align-items:center;gap:12px;padding:4px 6px}.sidebar-brand-mark{display:grid;place-items:center;width:42px;height:42px;flex:0 0 42px;border-radius:12px;background:#0d6efd;color:#fff;box-shadow:0 4px 12px #0d6efd44}.sidebar-brand-mark svg{width:23px;height:23px}.sidebar-brand strong{display:block;font-size:17px;line-height:1.15;letter-spacing:-.01em}.sidebar-brand small{display:block;margin-top:2px;color:#b8c9e8;font-size:12px}.sidebar-nav{position:relative;z-index:1;display:grid;gap:6px;padding:18px 0}.sidebar-nav a,.sidebar-nav-toggle{display:flex;align-items:center;gap:12px;width:100%;padding:10px 13px;border:0;border-radius:10px;background:transparent;color:#d6e3fa;text-decoration:none;font:inherit;font-weight:500;font-size:14px;text-align:left;cursor:pointer}.sidebar-nav a svg,.sidebar-nav-toggle svg{flex:0 0 18px;width:18px;height:18px;opacity:.92}.sidebar-nav a:hover,.sidebar-nav-toggle:hover{background:#ffffff14;color:#fff}.sidebar-nav a[aria-current="page"],.sidebar-nav-toggle[aria-current="page"]{background:#0d6efd;color:#fff;font-weight:600;box-shadow:0 6px 16px #0d6efd45}.sidebar-nav-chevron{margin-left:auto;width:15px!important;height:15px!important;transition:transform .16s ease}.sidebar-nav-toggle[aria-expanded="true"] .sidebar-nav-chevron{transform:rotate(180deg)}.sidebar-subnav{display:grid;gap:3px;padding:2px 0 4px 32px}.sidebar-subnav[hidden]{display:none}.sidebar-subnav a{padding:7px 11px;font-size:13px;color:#b8c9e8;border-radius:8px}.sidebar-subnav a:hover,.sidebar-subnav a[aria-current="page"]{background:#ffffff16;color:#fff;box-shadow:none}.sidebar-footer{margin-top:auto;padding-top:14px;border-top:1px solid #ffffff1a}.sidebar-user-trigger{display:flex;align-items:center;gap:11px;width:100%;padding:8px 6px;border:0;border-radius:10px;background:transparent;color:#fff;text-align:left;cursor:pointer}.sidebar-user-trigger:hover{background:#ffffff10}.sidebar-user-caret{margin-left:auto;width:16px;height:16px;color:#b8c9e8;transition:transform .16s ease}.sidebar-user-trigger[aria-expanded="true"] .sidebar-user-caret{transform:rotate(180deg)}.sidebar-user-menu{padding-top:8px}.sidebar-user-menu[hidden]{display:none}.sidebar-signout{position:relative;z-index:1;width:100%;margin-top:0;padding:9px 12px;border-radius:8px;text-align:left;font-size:13px;background:#ffffff14;color:#fff}.sidebar-signout:hover{background:#ffffff24}.admin-main{padding:20px 30px 60px;background:#f4f7fc;min-width:0}.admin-main>.alert{max-width:1100px;margin:0 auto 15px}
        .create-book-page{max-width:1160px;margin:0 auto}.admin-breadcrumb{display:inline-flex;align-items:center;gap:8px;margin:0 0 14px;color:#22436f;text-decoration:none;font-size:14px}.create-book-heading{display:flex;align-items:center;gap:16px;margin-bottom:22px}.create-book-heading-icon{display:grid;place-items:center;width:62px;height:62px;flex:0 0 62px;border-radius:16px;background:linear-gradient(135deg,#e8f0ff,#dce8ff);color:#1d63dc;box-shadow:0 6px 16px #1d63dc18}.create-book-heading-icon svg{width:32px;height:32px}.create-book-heading h1{margin:0 0 4px;font-size:28px;letter-spacing:-.02em}.create-book-heading p{margin:0;color:#405a80;font-size:14px;line-height:1.5}.create-book-card{margin:0;padding:26px 32px 24px;border:1px solid #dbe4f3;border-radius:14px;background:#fff;box-shadow:0 12px 32px #10294f0c}.create-book-card-heading{display:flex;align-items:center;gap:11px;margin:0 0 14px;padding-bottom:12px;border-bottom:1px solid #edf2f9;color:#10294f;font-size:19px}.create-book-card-heading svg{width:21px;height:21px;color:#246dec}.create-book-fields{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));column-gap:20px;row-gap:14px}.create-book-fields label,.cover-field-label{margin:0 0 6px;color:#1f3656;font-size:13px;font-weight:700;letter-spacing:.01em}.required-mark{color:#e43d4d}.field-optional{color:#7587a2;font-weight:500;font-size:12px}.contributor-list:has([data-contributor-row]:only-child) [data-remove-contributor]{display:none}.contributor-remove-btn{margin-top:8px;padding:7px 12px;font-size:12px}.create-book-fields input,.create-book-fields select,.create-book-page .contributor-card input,.create-book-page .contributor-card select,.create-book-page .contributor-card textarea,#cover_alt_text{border:1px solid #cfd9e8;border-radius:9px;background:#fbfdff;color:#172d4e;font-size:14px;transition:border-color .15s ease,box-shadow .15s ease,background .15s ease}.create-book-fields input,.create-book-fields select,.create-book-page .contributor-card input:not([type="checkbox"]),#cover_alt_text{height:41px;padding:8px 13px}.create-book-fields input:focus,.create-book-fields select:focus,.create-book-page .contributor-card input:focus,.create-book-page .contributor-card textarea:focus,#cover_alt_text:focus{background:#fff;border-color:#2563eb;box-shadow:0 0 0 3px #2563eb1c;outline:0}.create-book-fields input::placeholder,#cover_alt_text::placeholder{color:#8a99b0}.create-book-page .contributor-group{margin:14px 0 0;padding:0;border:0;border-radius:0;background:transparent}.create-book-page .contributor-card{padding:6px 0 16px;margin:0 0 12px;border:0;border-bottom:1px solid #edf2f9;border-radius:0;background:transparent;box-shadow:none}.create-book-page .contributor-card:last-child{border-bottom:0;margin-bottom:4px;padding-bottom:6px}.create-book-page .contributor-card .row{grid-template-columns:repeat(3,minmax(0,1fr));gap:14px 18px}.create-book-page .contributor-card label{margin:0 0 6px;font-size:13px;color:#1f3656}.cover-field-label{display:block;margin-top:18px}.cover-upload-layout{display:grid;grid-template-columns:1fr;gap:14px;align-items:stretch}.cover-dropzone{display:flex;min-height:132px;padding:18px 20px;flex-direction:column;align-items:center;justify-content:center;gap:10px;border:1.5px dashed #a7bfe4;border-radius:12px;background:#f8fbff;text-align:center;cursor:pointer;color:#172d4e;transition:border-color .15s ease,background .15s ease}.cover-dropzone-placeholder{display:flex;flex-direction:column;align-items:center;gap:4px}.cover-dropzone:hover,.cover-dropzone.is-dragging{border-color:#2874f1;background:#eef5ff}.cover-dropzone svg{width:32px;height:32px;margin-bottom:2px;color:#2874f1}.cover-dropzone strong{font-size:14px}.cover-dropzone small{color:#607493;font-size:12px}.choose-file-pill{display:inline-block;margin-top:6px;padding:7px 17px;border-radius:20px;background:#e6efff;color:#1760dc;font-size:13px;font-weight:700}.cover-file-input{position:absolute;width:1px;height:1px;overflow:hidden;clip:rect(0,0,0,0);white-space:nowrap;clip-path:inset(50%)}.cover-preview-image{display:none;max-width:180px;max-height:160px;object-fit:contain;border-radius:8px;box-shadow:0 6px 18px #10294f1c}.cover-upload-help{margin:8px 0 0;color:#647894;font-size:12px}.create-book-actions{margin-top:20px}.create-book-actions .button-primary{display:inline-flex;align-items:center;gap:8px;padding:11px 20px;border-radius:9px;background:#062552}.create-book-actions .button-secondary{padding:11px 18px;border:1px solid #aebdd4;border-radius:9px;background:#fff}.cover-dropzone{margin:0;font-weight:400}@media(max-width:1020px){.create-book-fields,.create-book-page .contributor-card .row{grid-template-columns:repeat(2,minmax(0,1fr))}}
        .book-title-subtitle-fields{grid-column:span 2;display:grid;grid-template-columns:minmax(0,2fr) minmax(0,1fr);gap:16px;min-width:0}.book-title-subtitle-fields>div{min-width:0}
        .create-book-fields:has(.about-book-field){column-gap:16px;row-gap:7px}.about-book-field{grid-column:1/-1}.about-book-field textarea{display:block;width:100%;min-height:90px;padding:9px 12px;border:1px solid #cfd9e8;border-radius:9px;background:#fbfdff;color:#172d4e;font-family:inherit;font-size:14px;line-height:1.5;resize:vertical;transition:border-color .15s ease,box-shadow .15s ease,background .15s ease}.about-book-field textarea:focus{background:#fff;border-color:var(--admin-primary,#123b70);box-shadow:0 0 0 3px #123b701a;outline:0}.about-book-field textarea::placeholder{color:#8a99b0}.about-book-field small{display:block;margin-top:3px;color:#607493;font-size:12px}
        .admin-form-section{margin:22px 0 0;padding:22px 0 0;border:0;border-top:1px solid #edf2f9;border-radius:0;background:transparent}.admin-form-section:first-of-type{margin-top:0;padding-top:0;border-top:0}.admin-form-section>h3{margin:0 0 5px;color:#10294f;font-size:16px}.admin-form-section>p{margin:0 0 14px;font-size:13px;line-height:1.5}.admin-form-section .create-book-fields{margin-top:12px}.admin-form-section .contributor-group{margin:12px 0 0}
        .admin-dashboard-actions{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:18px;margin:22px 0 28px}.admin-dashboard-card{display:flex;align-items:center;gap:17px;min-height:132px;margin:0;padding:22px;border:1px solid #dbe4f3;border-radius:13px;background:#fff;box-shadow:0 8px 24px #17386a0d;color:#12294e;text-decoration:none;transition:transform .16s ease,box-shadow .16s ease}.admin-dashboard-card:hover{transform:translateY(-2px);box-shadow:0 12px 28px #17386a18}.admin-dashboard-card-icon{display:grid;place-items:center;width:55px;height:55px;flex:0 0 55px;border-radius:15px;background:#e7efff;color:#2672ee}.admin-dashboard-card-icon svg{width:28px;height:28px}.admin-dashboard-card h2{margin:0 0 5px;font-size:19px}.admin-dashboard-card p{margin:0;color:#657894;font-size:13px;line-height:1.5}.admin-section-title{margin:26px 0 12px;font-size:20px}
        .admin-dashboard-header{display:flex;align-items:center;justify-content:space-between;gap:18px;margin:0 0 18px}.admin-dashboard-header h1{margin:0 0 5px}.admin-dashboard-header p{margin:0 0 9px}.admin-add-book-button{flex:0 0 auto;background:#1760dc}
        .book-workflow-nav{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:10px;margin:16px 0 22px}.book-workflow-nav a{padding:11px 13px;border:1px solid #dbe4f3;border-radius:9px;background:#fff;color:#284567;font-size:13px;font-weight:700;text-decoration:none}.book-workflow-nav a:hover,.book-workflow-nav a[aria-current="step"]{border-color:#8db1f2;background:#edf4ff;color:#1547a4}
        .book-workflow-grid{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:16px;margin-top:18px}.book-workflow-card{display:flex;min-width:0;min-height:235px;flex-direction:column;padding:20px;border:1px solid #dbe4f3;border-radius:12px;background:#fff;box-shadow:0 7px 22px #17386a0a}.book-workflow-step-label{color:#2866c8;font-size:11px;font-weight:700;letter-spacing:.06em}.book-workflow-card h2{margin:10px 0 8px;font-size:19px}.book-workflow-card p{margin:0 0 12px;color:#586d8c;font-size:13px;line-height:1.55}.book-workflow-card .muted{margin-top:auto;color:#657894}.book-workflow-card .button{align-self:flex-start;margin-top:8px;background:#1760dc}
        .chapter-content-table{min-width:860px}.chapter-content-table th{background:#f5f8fd;font-size:13px}.chapter-content-table td{font-size:13px}.chapter-table-title{font-weight:700;color:#193458}.chapter-table-content{max-width:330px;color:#657894}.chapter-row-details>summary{color:#1760dc;font-weight:700;cursor:pointer}.chapter-row-details[open]>summary{margin-bottom:12px}.chapter-row-details form{min-width:300px;padding:12px 0}.chapter-row-details .row{gap:10px}.chapter-row-details label{font-size:12px}.chapter-row-details textarea{min-height:110px}
        .front-matter-grid{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:4px 18px}.front-matter-field textarea{height:78px;min-height:78px;padding:8px 10px;resize:vertical}
        @media(max-width:900px){.admin-ui .site-header{padding:0 20px}.admin-brand{font-size:18px}.admin-top-search{width:min(330px,30vw)}.admin-top-actions{gap:14px}.admin-shell{grid-template-columns:1fr;min-height:0}.admin-sidebar{display:flex;align-items:center;gap:14px;position:relative;top:auto;height:auto;min-height:0;overflow:visible;padding:10px 22px}.admin-sidebar:after{display:none}.sidebar-brand{display:none}.sidebar-nav{display:flex;flex:1;flex-wrap:wrap;align-items:center;gap:4px;padding:0}.sidebar-nav a{padding:9px 10px}.admin-sidebar form{margin:0}.sidebar-signout{width:auto;margin:0;padding:9px 12px}.admin-main{padding:24px 24px 50px}.cover-upload-layout{gap:16px}}
        @media(max-width:760px){.admin-ui .site-header{height:auto;min-height:62px;padding:10px 14px;flex-direction:row;align-items:center;flex-wrap:wrap;gap:10px}.admin-top-search{order:3;width:100%;max-width:none;margin:0}.admin-top-actions{gap:10px;margin-left:auto}.admin-profile>span:not(.admin-avatar),.admin-profile-caret{display:none}.admin-sidebar{display:block;padding:10px 14px}.sidebar-nav{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));padding:0}.admin-sidebar form{margin:10px 0 0}.sidebar-signout{width:100%}.admin-main{padding:18px 16px 40px}.row,.front-matter-grid,.book-workflow-grid,.book-workflow-nav{grid-template-columns:1fr}.admin-dashboard-header{align-items:flex-start;flex-direction:column}.admin-add-book-button{width:100%;text-align:center}main{padding:0 16px 40px}.card{padding:18px}table{font-size:14px}.admin-dashboard-actions{grid-template-columns:repeat(2,minmax(0,1fr));gap:12px}.cover-upload-layout{grid-template-columns:1fr}.cover-illustration{display:none}}
        @media(max-width:680px){.admin-brand{font-size:17px}.admin-brand svg{width:29px;height:29px}.admin-brand small{font-size:13px}.create-book-heading{align-items:flex-start;gap:12px}.create-book-heading-icon{width:50px;height:50px;flex-basis:50px;border-radius:13px}.create-book-heading-icon svg{width:27px;height:27px}.create-book-heading h1{font-size:23px}.create-book-heading p{font-size:13px}.create-book-card{padding:18px}.create-book-fields,.create-book-page .contributor-card .row{grid-template-columns:1fr}.book-title-subtitle-fields{grid-column:1/-1;grid-template-columns:1fr;gap:12px}.admin-dashboard-actions{grid-template-columns:1fr;gap:12px}.admin-dashboard-card{min-height:112px;padding:18px}.admin-section-title{font-size:19px}}
    .login-ui{background:#f1f5fb}.login-ui .site-header{padding-top:15px;padding-bottom:15px}.login-ui main{max-width:1080px;padding-top:34px;padding-bottom:56px}.login-layout{display:grid;grid-template-columns:minmax(0,.92fr) minmax(0,1.08fr);max-width:980px;min-height:560px;margin:0 auto;overflow:hidden;border:1px solid #dfe7f2;border-radius:22px;background:#fff;box-shadow:0 24px 70px #16386516}.login-aside{position:relative;display:flex;flex-direction:column;justify-content:center;min-width:0;padding:52px 44px;overflow:hidden;background:radial-gradient(circle at 100% 0%,#1d5bb0 0,transparent 36%),linear-gradient(145deg,#082d66,#061b42 78%);color:#fff}.login-aside:after{position:absolute;right:-110px;bottom:-150px;width:340px;height:340px;border:1px solid #ffffff20;border-radius:50%;box-shadow:0 0 0 34px #ffffff08,0 0 0 68px #ffffff06;content:"";pointer-events:none}.login-kicker,.login-form-kicker{font-size:11px;font-weight:800;letter-spacing:.13em}.login-kicker{color:#c6d9fc}.login-art{display:grid;place-items:center;width:116px;height:108px;margin:38px 0 25px;border:1px solid #ffffff30;border-radius:24px;background:#ffffff12;color:#fff}.login-art svg{width:95px;height:84px}.login-aside h1{max-width:390px;margin:0 0 14px;color:#fff;font-size:clamp(29px,3vw,39px);line-height:1.13;letter-spacing:-.035em}.login-aside>p{max-width:380px;margin:0;color:#d0ddf3;font-size:15px;line-height:1.7}.login-trust{position:relative;z-index:1;display:flex;align-items:center;gap:10px;margin-top:35px;color:#e3edff;font-size:13px}.login-trust span{display:grid;place-items:center;width:23px;height:23px;border-radius:50%;background:#ffffff1a;color:#c5dcff;font-weight:800}.login-content{display:flex;flex-direction:column;justify-content:center;min-width:0;padding:54px clamp(28px,5vw,68px)}.login-form-kicker{color:#3471cc}.login-form-heading h2{margin:12px 0 7px;color:#10294f;font-size:32px;letter-spacing:-.03em}.login-form-heading p{margin:0;color:#667894;font-size:14px}.login-form{margin-top:28px}.login-form label{margin:17px 0 8px;color:#203958;font-size:13px}.login-form input:not([type=checkbox]){height:48px;padding:0 14px;border:1px solid #cfdaea;border-radius:9px;background:#fbfcff;color:#142d50;font-size:14px}.login-form input:not([type=checkbox])::placeholder{color:#98a5b8}.login-form input:not([type=checkbox]):focus{border-color:#3479e7;outline:3px solid #3479e71a}.login-form .login-remember{display:flex;align-items:center;gap:9px;margin:17px 0;color:#4e607a;font-weight:500}.login-remember input{width:16px;height:16px;margin:0;accent-color:#1760dc}.login-submit{display:flex;align-items:center;justify-content:center;gap:10px;width:100%;min-height:48px;margin-top:22px;border-radius:9px;background:linear-gradient(100deg,#145bd0,#2878ed);box-shadow:0 8px 18px #1760dc30}.login-submit span{font-size:19px;line-height:1}.login-submit:hover{background:#104eaf}.login-register{margin:23px 0 0;color:#667894;text-align:center;font-size:13px}.login-register a{color:#155dc7;font-weight:700;text-decoration:none}.login-register a:hover{text-decoration:underline}.login-ui .error{margin:7px 0 0;font-size:13px}
    .admin-dashboard-eyebrow{display:block;margin-bottom:8px;color:#3971c4;font-size:11px;font-weight:800;letter-spacing:.12em}.admin-dashboard-header h1{font-size:clamp(25px,3vw,32px);letter-spacing:-.03em}.admin-dashboard-summary{display:flex;align-items:center;gap:12px;margin:0 0 20px;padding:13px 16px;border:1px solid #dbe6f5;border-radius:11px;background:linear-gradient(100deg,#eaf2ff,#f7faff);color:#536985;font-size:13px}.admin-dashboard-summary strong{color:#16345f;font-size:16px}.admin-dashboard-summary-mark{display:grid;place-items:center;width:34px;height:34px;border-radius:10px;background:#d9e8ff;color:#2467ca;font-weight:800}.admin-dashboard-actions{grid-template-columns:repeat(3,minmax(0,1fr));gap:14px;margin:20px 0 30px}.admin-dashboard-card{min-width:0;align-items:flex-start;min-height:148px;padding:20px 17px}.admin-dashboard-card>span:last-child{min-width:0}.admin-dashboard-card h2{font-size:17px;line-height:1.3}.admin-dashboard-card p{font-size:12px;line-height:1.55}.admin-section-title{margin:28px 0 14px;font-size:21px}.admin-main>.card{border-color:#e0e8f4;border-radius:13px;box-shadow:0 8px 24px #17386a0a}.admin-books-table th{padding:13px 12px;background:#f6f8fc;font-size:12px;text-transform:uppercase;letter-spacing:.045em}.admin-books-table td{padding:14px 12px;font-size:13px}.admin-books-table td:first-child strong{display:inline-block;margin-bottom:4px;color:#183558;font-size:14px}.admin-books-table td:last-child a{font-weight:700;text-decoration:none}.admin-books-table td:last-child a:hover{text-decoration:underline}.admin-books-table .badge{background:#eef3fb;color:#385778}
    .login-ui .site-header nav{gap:14px}.login-ui .site-header nav a:last-child{padding:9px 13px;border:1px solid #ffffff55;border-radius:8px}
    @media(max-width:1050px){.admin-dashboard-actions{grid-template-columns:repeat(2,minmax(0,1fr))}}
    @media(max-width:680px){.login-ui .site-header{padding:12px 16px;flex-wrap:wrap;gap:10px}.login-ui .site-header nav{gap:8px}.login-ui .site-header nav a:last-child{padding:7px 9px}.login-ui main{padding:24px 14px 38px}.login-layout{grid-template-columns:1fr;min-height:0;border-radius:16px}.login-aside{min-height:250px;padding:27px 25px 30px}.login-aside:after{right:-170px;bottom:-220px}.login-art{width:74px;height:68px;margin:19px 0 15px;border-radius:17px}.login-art svg{width:64px;height:58px}.login-aside h1{max-width:480px;font-size:28px}.login-aside>p{font-size:13px}.login-trust{margin-top:17px;font-size:12px}.login-content{padding:34px 25px 32px}.login-form-heading h2{font-size:27px}.login-form{margin-top:21px}.admin-dashboard-actions{grid-template-columns:1fr;gap:11px;margin:16px 0 25px}.admin-dashboard-card{min-height:0;padding:17px}.admin-dashboard-card-icon{width:48px;height:48px;flex-basis:48px}.admin-dashboard-header{gap:12px}.admin-dashboard-summary{margin-bottom:16px}.admin-books-table{min-width:0!important}.admin-books-table thead{position:absolute;width:1px;height:1px;padding:0;margin:-1px;overflow:hidden;clip:rect(0,0,0,0);white-space:nowrap;border:0}.admin-books-table tbody{display:grid;gap:11px}.admin-books-table tbody tr{display:block;padding:5px 11px;border:1px solid #e1e8f2;border-radius:10px;background:#fff}.admin-books-table td{display:grid;grid-template-columns:76px minmax(0,1fr);gap:10px;padding:10px 2px;border-bottom:1px solid #edf1f6;overflow-wrap:anywhere}.admin-books-table td:before{content:attr(data-label);color:#71829a;font-size:11px;font-weight:700;text-transform:uppercase;letter-spacing:.04em}.admin-books-table td:last-child{border-bottom:0}.admin-books-table td[colspan]{display:block}.admin-books-table td[colspan]:before{display:none}.admin-books-table td:first-child strong{font-size:13px}.admin-main>.card{padding:12px}}
    @media(max-width:760px){.admin-ui .site-header{justify-content:center;padding-right:16px;padding-left:16px}.admin-brand{gap:10px}.admin-brand svg{width:32px;height:32px}.sidebar-nav{gap:8px}.sidebar-nav a{min-height:54px;padding:8px 10px;border:1px solid #ffffff20;background:#ffffff09}.sidebar-nav a svg{display:grid;box-sizing:content-box;flex:0 0 18px;width:18px;height:18px;padding:8px;border-radius:9px;background:#ffffff14;color:#d9e7ff}.sidebar-nav a[aria-current="page"] svg{background:#ffffff25;color:#fff}.sidebar-signout{min-height:44px}}
    @media(max-width:460px){.admin-sidebar{padding:10px 12px}.sidebar-nav{grid-template-columns:minmax(0,1fr);gap:6px}.sidebar-nav a{min-height:50px;padding:7px 9px}.admin-ui .site-header{min-height:66px}.admin-brand{gap:9px}.admin-brand-divider{height:24px}}
    @media(min-width:901px){.admin-shell{min-height:100vh}.admin-sidebar{height:100vh;min-height:100vh}.sidebar-close-toggle{display:none}}
    .sidebar-brand{color:#fff;text-decoration:none}
    .admin-shell.sidebar-hidden{grid-template-columns:minmax(0,1fr)}.admin-shell.sidebar-hidden .admin-sidebar{display:none}
    .sidebar-toggle{display:inline-flex;align-items:center;gap:8px;margin:0 0 16px;padding:8px 11px;border:1px solid #d5deef;border-radius:8px;background:#fff;color:#16345f;font-size:13px;font-weight:700;cursor:pointer}
    .sidebar-toggle svg{width:18px;height:18px}.sidebar-toggle:hover{background:#edf4ff}.sidebar-toggle:focus-visible{outline:3px solid #2874f155;outline-offset:2px}
    .sidebar-header{display:flex;align-items:center;justify-content:space-between;gap:8px;padding:2px 4px 10px}.sidebar-header .sidebar-brand{padding:0;border:0}
    @media(max-width:520px){
        .admin-shell:not(.sidebar-hidden){grid-template-columns:minmax(132px,34vw) minmax(0,1fr);min-height:calc(100vh - 66px);align-items:stretch}
        .admin-shell:not(.sidebar-hidden) .admin-sidebar{display:flex;align-items:stretch;flex-direction:column;position:sticky;top:0;align-self:start;height:calc(100vh - 66px);min-height:calc(100vh - 66px);overflow-x:hidden;overflow-y:auto;padding:12px 8px}
        .admin-shell:not(.sidebar-hidden) .sidebar-brand{display:flex;gap:7px;padding:0 2px}
        .admin-shell:not(.sidebar-hidden) .sidebar-brand-mark{width:30px;height:30px;flex-basis:30px}
        .admin-shell:not(.sidebar-hidden) .sidebar-brand strong{font-size:12px}
        .admin-shell:not(.sidebar-hidden) .sidebar-brand small{font-size:10px}
        .admin-shell:not(.sidebar-hidden) .sidebar-header{gap:4px;padding:0 0 8px}
        .admin-shell:not(.sidebar-hidden) .sidebar-close-toggle{width:28px;height:28px;flex-basis:28px}
        .admin-shell:not(.sidebar-hidden) .sidebar-nav{display:grid;grid-template-columns:minmax(0,1fr);gap:5px;padding:9px 0}
        .admin-shell:not(.sidebar-hidden) .sidebar-nav a,.admin-shell:not(.sidebar-hidden) .sidebar-nav-toggle{min-height:42px;padding:7px 6px;gap:6px;border:0;background:transparent;font-size:12px}
        .admin-shell:not(.sidebar-hidden) .sidebar-nav a svg,.admin-shell:not(.sidebar-hidden) .sidebar-nav-toggle svg:not(.sidebar-nav-chevron){flex:0 0 16px;width:16px;height:16px}
        .admin-shell:not(.sidebar-hidden) .sidebar-subnav{padding-left:14px}
        .admin-shell:not(.sidebar-hidden) .sidebar-subnav a{padding:6px 5px;font-size:11px}
        .admin-shell:not(.sidebar-hidden) .sidebar-footer{padding-top:8px}
        .admin-shell:not(.sidebar-hidden) .sidebar-user-trigger{gap:6px;padding:6px 0}
        .admin-shell:not(.sidebar-hidden) .sidebar-user-avatar{width:30px;height:30px;flex-basis:30px}
        .admin-shell:not(.sidebar-hidden) .sidebar-user-meta small{font-size:9px}
        .admin-shell:not(.sidebar-hidden) .sidebar-signout{padding:7px 5px;font-size:11px}
        .admin-main{padding:12px 10px 30px}
    }
    @media(max-width:390px){
        .admin-shell:not(.sidebar-hidden){grid-template-columns:60px minmax(0,1fr)}
        .admin-shell:not(.sidebar-hidden) .sidebar-brand{display:none}
        .admin-shell:not(.sidebar-hidden) .sidebar-header{justify-content:center}
        .admin-shell:not(.sidebar-hidden) .sidebar-nav a,.admin-shell:not(.sidebar-hidden) .sidebar-nav-toggle{justify-content:center;padding:7px 4px}
        .admin-shell:not(.sidebar-hidden) .sidebar-nav a>span,.admin-shell:not(.sidebar-hidden) .sidebar-nav-toggle>span:not(.sidebar-nav-chevron){position:absolute;width:1px;height:1px;padding:0;margin:-1px;overflow:hidden;clip:rect(0,0,0,0);white-space:nowrap;border:0}
        .admin-shell:not(.sidebar-hidden) .sidebar-nav-chevron{display:none}
        .admin-shell:not(.sidebar-hidden) .sidebar-nav>div{position:relative}
        .admin-shell:not(.sidebar-hidden) .sidebar-subnav{position:absolute;top:0;left:100%;z-index:5;min-width:130px;padding:7px;border:1px solid #ffffff24;border-radius:8px;background:#041d4a;box-shadow:0 8px 22px #00102d55}
        .admin-shell:not(.sidebar-hidden) .sidebar-user-meta{position:absolute;width:1px;height:1px;padding:0;margin:-1px;overflow:hidden;clip:rect(0,0,0,0);white-space:nowrap;border:0}
        .admin-shell:not(.sidebar-hidden) .sidebar-user-trigger{justify-content:center}
        .admin-shell:not(.sidebar-hidden) .sidebar-footer{position:relative}
        .admin-shell:not(.sidebar-hidden) .sidebar-user-menu{position:absolute;bottom:0;left:100%;z-index:5;width:130px;padding:7px;border:1px solid #ffffff24;border-radius:8px;background:#041d4a}
    }
    .sidebar-close-toggle{display:grid;place-items:center;width:34px;height:34px;flex:0 0 34px;padding:0;border:0;border-radius:8px;background:#ffffff14;color:#fff;cursor:pointer}.sidebar-close-toggle:hover{background:#ffffff2a}.sidebar-close-toggle svg{width:18px;height:18px}
    .sidebar-open-toggle{display:none}.admin-shell.sidebar-hidden .sidebar-close-toggle{display:none}.admin-shell.sidebar-hidden .sidebar-open-toggle{display:inline-flex}
    @media(min-width:521px) and (max-width:900px){.admin-shell{grid-template-columns:minmax(185px,30vw) minmax(0,1fr);min-height:100vh;align-items:stretch}.admin-sidebar{display:flex;flex-direction:column;position:sticky;top:0;align-self:start;height:100vh;min-height:100vh;overflow-y:auto;padding:16px 10px}.sidebar-brand{display:flex;padding:0;border:0}.sidebar-nav{display:grid;grid-template-columns:minmax(0,1fr);gap:5px;padding:15px 0}.sidebar-nav a,.sidebar-nav-toggle{min-height:0;padding:10px 8px;border:0;background:transparent;gap:8px;font-size:13px}.admin-sidebar form{margin:0}.sidebar-signout{width:100%;margin-top:5px;padding:10px 8px}.admin-main{padding:18px 14px 40px}.admin-dashboard-actions{grid-template-columns:minmax(0,1fr)}}
    .sidebar-user-avatar{display:grid;place-items:center;width:36px;height:36px;flex:0 0 36px;border-radius:50%;background:#156ef5;color:#fff;font-size:12px;font-weight:700}.sidebar-user-meta{min-width:0}.sidebar-user-meta strong{display:block;font-size:13px;color:#fff;white-space:nowrap;overflow:hidden;text-overflow:ellipsis}.sidebar-user-meta small{display:block;font-size:11px;color:#a8bcdf;white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
    .dash-topbar{display:flex;align-items:center;justify-content:space-between;gap:14px;margin:0 0 18px}.dash-search{position:relative;flex:1;max-width:440px}.dash-search input{height:40px;padding:0 66px 0 38px;border:1px solid #dbe4f3;border-radius:10px;background:#fff;font-size:13px;color:#12294e}.dash-search svg{position:absolute;left:12px;top:50%;transform:translateY(-50%);width:16px;height:16px;color:#647894;pointer-events:none}.dash-kbd{position:absolute;right:10px;top:50%;transform:translateY(-50%);padding:3px 7px;border:1px solid #e2e8f0;border-radius:6px;background:#f8fafc;color:#64748b;font-size:11px;font-weight:700;pointer-events:none}.dash-topbar-right{display:flex;align-items:center;gap:10px}.dash-avatar-badge{display:grid;place-items:center;width:36px;height:36px;border-radius:50%;background:#1e5bd7;color:#fff;font-size:12px;font-weight:700}
    .dash-hero{position:relative;overflow:hidden;display:flex;align-items:center;justify-content:space-between;gap:20px;padding:22px 26px;margin:0 0 18px;border:1px solid #dbe6f5;border-radius:14px;background:linear-gradient(120deg,#f5f9ff 0%,#eaf2ff 60%,#dfeaff 100%)}.dash-hero-copy{position:relative;z-index:1}.dash-hero-copy h1{margin:0 0 6px;font-size:clamp(24px,2.8vw,30px);letter-spacing:-.025em}.dash-hero-copy p{margin:0;color:#4f6482;font-size:14px}.dash-hero-art{display:flex;align-items:center;gap:18px}.dash-hero-art svg{width:92px;height:62px;opacity:.85}
    .dash-kpi-grid{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:14px;margin:0 0 18px}.dash-kpi-card{display:flex;align-items:center;gap:14px;padding:16px 18px;border:1px solid #dbe4f3;border-radius:13px;background:#fff;box-shadow:0 6px 18px #17386a08}.dash-kpi-icon{display:grid;place-items:center;width:44px;height:44px;flex:0 0 44px;border-radius:12px}.dash-kpi-icon svg{width:21px;height:21px}.dash-kpi-blue{background:#eaf2ff;color:#1d63dc}.dash-kpi-green{background:#eaf8ef;color:#1d8a4e}.dash-kpi-amber{background:#fff4e2;color:#c47a16}.dash-kpi-value{display:block;font-size:24px;font-weight:800;line-height:1.1;color:#10294f}.dash-kpi-label{display:block;margin-top:3px;font-size:12px;color:#647894;font-weight:600}
    .dash-action-card{position:relative;padding-right:34px}.dash-action-chevron{position:absolute;right:14px;top:50%;transform:translateY(-50%);color:#8394ad;font-size:18px;font-weight:700}
    .dash-charts-grid{display:grid;grid-template-columns:1.25fr 1fr;gap:16px;margin:0 0 24px}.dash-chart-card{margin:0;padding:20px 22px;border:1px solid #dbe4f3;border-radius:13px;background:#fff;box-shadow:0 6px 18px #17386a08}.dash-chart-card h3{margin:0 0 14px;font-size:16px;color:#10294f}.dash-bars-wrap{display:flex;align-items:flex-end;justify-content:space-between;gap:12px;height:155px;padding:10px 4px 0;border-bottom:1px solid #e6ecf5}.dash-bar-col{flex:1;display:flex;flex-direction:column;align-items:center;gap:6px;height:100%;justify-content:flex-end}.dash-bar-stack{display:flex;flex-direction:column;justify-content:flex-end;width:26px;height:125px;border-radius:6px 6px 2px 2px;overflow:hidden;background:#f4f7fc}.dash-bar-chapters{background:#9ec2ff;min-height:0}.dash-bar-published{background:#1760dc;min-height:0}.dash-bar-label{font-size:11px;color:#647894;font-weight:600}.dash-legend{display:flex;flex-wrap:wrap;gap:14px;margin-top:12px;font-size:12px;color:#4f6482}.dash-dot{display:inline-block;width:9px;height:9px;border-radius:50%;margin-right:6px}.dash-donut-layout{display:flex;align-items:center;gap:22px;flex-wrap:wrap}.dash-donut{position:relative;width:128px;height:128px;flex:0 0 128px}.dash-donut svg{width:100%;height:100%;transform:rotate(-90deg)}.dash-donut-center{position:absolute;inset:0;display:flex;flex-direction:column;align-items:center;justify-content:center;text-align:center}.dash-donut-center strong{font-size:22px;line-height:1.1;color:#10294f}.dash-donut-center small{font-size:11px;color:#647894}.dash-status-list{display:grid;gap:10px;flex:1;min-width:150px}.dash-status-row{display:flex;align-items:center;justify-content:space-between;gap:10px;font-size:13px;color:#334e70}
    .dash-books-head{display:flex;align-items:center;justify-content:space-between;gap:12px;margin:24px 0 12px}.dash-books-head h2{margin:0}.dash-book-cell{display:flex;align-items:center;gap:12px}.dash-book-thumb{width:38px;height:48px;flex:0 0 38px;border-radius:6px;object-fit:cover;border:1px solid #dbe4f3}.dash-book-thumb-fallback{display:grid;place-items:center;width:38px;height:48px;flex:0 0 38px;border-radius:6px;background:linear-gradient(145deg,#1b3a63,#0b1f3b);color:#fff;font-size:11px;font-weight:700}.status-pill{display:inline-flex;align-items:center;gap:5px;padding:4px 10px;border-radius:99px;font-size:12px;font-weight:700}.status-pill.published{background:#eaf8ef;color:#1c7c46}.status-pill.review{background:#fff4e2;color:#b26a0c}.status-pill.draft,.status-pill.archived{background:#eef2f7;color:#526174}.dash-row-actions{display:flex;align-items:center;gap:8px}.dash-icon-btn{display:inline-grid;place-items:center;width:30px;height:30px;border:1px solid #dbe4f3;border-radius:7px;background:#fff;color:#2c4a73;text-decoration:none}.dash-icon-btn:hover{background:#eef4ff;border-color:#9bb6df}.dash-icon-btn svg{width:15px;height:15px}
    .materials-page{max-width:1160px;margin:0 auto}.materials-book-banner{display:flex;align-items:center;justify-content:space-between;gap:14px;flex-wrap:wrap;padding:14px 18px;margin:0 0 14px;border:1px solid #cfe0f5;border-radius:12px;background:linear-gradient(120deg,#f5f9ff,#eaf2ff)}.materials-book-kicker{display:block;font-size:11px;font-weight:800;letter-spacing:.05em;text-transform:uppercase;color:#1d63dc;margin-bottom:3px}.materials-book-banner strong{display:block;font-size:16px;color:#10294f}.materials-book-banner small{display:block;margin-top:2px;font-size:12px;color:#566c8a}.materials-file-meta{display:flex;flex-wrap:wrap;gap:16px;margin:0 0 12px;padding:10px 14px;border:1px solid #e1e8f4;border-radius:9px;background:#f8fbff;font-size:13px;color:#2b4467}.materials-lock-note{padding:12px 15px;border:1px solid #f0d799;border-radius:10px;background:#fff9eb;color:#6e4f12;font-size:13px;line-height:1.5}.materials-card{margin:18px 0;padding:22px 26px;border:1px solid #dbe4f3;border-radius:14px;background:#fff;box-shadow:0 8px 24px #10294f0a}.materials-card-head{display:flex;align-items:flex-start;justify-content:space-between;gap:14px;padding-bottom:14px;margin-bottom:16px;border-bottom:1px solid #edf2f9}.materials-card-head h2{margin:0 0 4px;font-size:18px;color:#10294f}.materials-card-sub{margin:0;color:#5d728f;font-size:13px;line-height:1.5}.prelim-thumbs-grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(92px,1fr));gap:10px;margin:0 0 12px}.prelim-thumb-item{border:1px solid #dbe4f3;border-radius:8px;padding:6px;background:#fbfdff;text-align:center}.prelim-thumb-item img{width:100%;height:112px;object-fit:contain;display:block;border-radius:4px}.prelim-thumb-item small{display:block;margin-top:4px;color:#586d8c;font-size:11px}.materials-remove-toggle{margin:0 0 14px;color:#8e1c1c;font-size:13px}.materials-upload-box{padding:14px 16px;border:1.5px dashed #a7bfe4;border-radius:10px;background:#f8fbff}.materials-upload-box label{margin:0 0 8px;font-size:13px;color:#1f3656}.materials-upload-box input[type="file"]{padding:8px 10px;border:1px solid #cfd9e8;border-radius:8px;background:#fff;font-size:13px}.book-files-grid{display:grid;gap:14px}.book-files-grid-two{grid-template-columns:repeat(2,minmax(0,1fr))}.book-files-grid-three{grid-template-columns:repeat(3,minmax(0,1fr))}.book-file-field{padding:14px 16px;border:1px solid #e1e8f4;border-radius:10px;background:#f9fbff}.book-file-field>label{margin:0 0 8px;font-size:13px;color:#10294f}.book-file-field input[type="file"]{padding:7px 9px;border:1px solid #cfd9e8;border-radius:8px;background:#fff;font-size:12px}.uploaded-book-file{display:flex;align-items:center;justify-content:space-between;gap:8px;margin:0 0 8px;padding:6px 10px;border-radius:7px;background:#eaf2ff;font-size:12px}.uploaded-book-file a{font-weight:700;overflow-wrap:anywhere}.materials-supporting-group{margin:16px 0 0;border-radius:10px}.materials-actions-bar{display:flex;gap:12px;flex-wrap:wrap;align-items:center;margin:20px 0 8px}.materials-actions-bar .button-primary{padding:11px 20px;border-radius:9px;background:#062552}
    body.modal-open{overflow:hidden}.tox-tinymce{max-width:100%;border-radius:9px!important}.admin-pagination-bar{display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:12px;margin-top:16px;padding-top:12px;border-top:1px solid #edf2f9;font-size:13px}.pagination{display:flex;align-items:center;gap:6px;list-style:none;margin:0;padding:0}.pagination li a,.pagination li span{display:inline-flex;align-items:center;justify-content:center;min-width:34px;height:34px;padding:0 10px;border:1px solid #d5deef;border-radius:8px;background:#fff;color:#173256;font-size:13px;font-weight:700;text-decoration:none}.pagination li a:hover{background:#eef4ff;border-color:#9bb6df}.pagination li.active span{background:#1760dc;border-color:#1760dc;color:#fff}.pagination li.disabled span{background:#f5f7fb;color:#98a7bd;cursor:not-allowed}.tags-field{padding:8px;border:1px solid #cbd7e9;border-radius:9px;background:#fff;transition:border-color .15s,box-shadow .15s}.tags-field:focus-within{border-color:#2563eb;box-shadow:0 0 0 3px #2563eb1c}.tags-chip-list{display:flex;flex-wrap:wrap;gap:6px}.tags-chip-list:not(:empty){margin-bottom:6px}.tag-chip{display:inline-flex;align-items:center;gap:6px;padding:4px 8px 4px 10px;border-radius:99px;border:1px solid #c9dcfa;background:#eaf2ff;color:#10294f;font-size:12px;font-weight:600}.tag-chip-remove{display:inline-grid;place-items:center;width:16px;height:16px;padding:0;border:0;border-radius:50%;background:#cfe0fc;color:#10294f;font-size:13px;line-height:1;cursor:pointer}.tag-chip-remove:hover{background:#1760dc;color:#fff}.tags-entry-input{width:100%;padding:4px;border:0;outline:0;background:transparent;font-size:13px;color:#172d4e}.setup-steps-card{padding:6px 24px;border-radius:14px;border-color:#dbe4f3}.setup-step-row{display:flex;align-items:center;justify-content:space-between;gap:16px;padding:18px 0;border-bottom:1px solid #edf2f9}.setup-step-row:last-child{border-bottom:0}.setup-step-info{display:grid;gap:4px;min-width:0}.setup-step-info strong{font-size:17px;color:#10294f}.setup-step-info .muted{font-size:13px}.setup-step-row .button{flex:0 0 auto;white-space:nowrap}.create-books-list-page{max-width:1240px}.admin-books-single-row th,.admin-books-single-row td{vertical-align:middle}.admin-books-single-row th,.admin-books-single-row .nowrap-cell{white-space:nowrap}.dash-book-text{min-width:0}.dash-book-text strong{margin-bottom:2px!important;line-height:1.3}.book-modal-backdrop{position:fixed;inset:0;z-index:60;display:flex;align-items:center;justify-content:center;padding:24px;background:rgba(6,29,70,.58);backdrop-filter:blur(2px)}.book-modal-backdrop[hidden]{display:none}.book-modal-dialog{width:min(1120px,100%);max-height:calc(100vh - 48px);display:flex;flex-direction:column;background:#fff;border:1px solid #dbe4f3;border-radius:16px;box-shadow:0 24px 64px rgba(6,25,66,.3);overflow:hidden}.book-modal-head{display:flex;align-items:center;justify-content:space-between;gap:16px;padding:18px 26px;border-bottom:1px solid #e6ecf5;background:#f8fbff}.book-modal-head h2{display:flex;align-items:center;gap:10px;margin:0;font-size:20px;color:#10294f}.book-modal-head h2 svg{width:22px;height:22px;color:#1760dc}.book-modal-close{display:grid;place-items:center;width:36px;height:36px;padding:0;border:1px solid #d5deef;border-radius:9px;background:#fff;color:#2b4467;font-size:22px;line-height:1;cursor:pointer}.book-modal-close:hover{background:#edf2fb;color:#10294f}.book-modal-body{padding:22px 26px 26px;overflow-y:auto;min-height:0}
    @media(max-width:1080px){.dash-kpi-grid{grid-template-columns:repeat(2,minmax(0,1fr))}.dash-charts-grid{grid-template-columns:1fr}.book-files-grid-three{grid-template-columns:repeat(2,minmax(0,1fr))}}
    @media(max-width:680px){.dash-topbar{flex-wrap:wrap}.dash-search{max-width:none;width:100%}.dash-hero{flex-direction:column;align-items:flex-start}.dash-hero-art svg{display:none}.dash-kpi-grid{grid-template-columns:repeat(2,minmax(0,1fr));gap:10px}.dash-kpi-card{padding:13px}.materials-card{padding:18px 16px}.materials-card-head{flex-direction:column}.book-files-grid-two,.book-files-grid-three{grid-template-columns:1fr}}
    .admin-ui{--admin-primary:#123b70;--admin-primary-hover:#0b2a52;--admin-primary-soft:#e9eff7;--admin-primary-muted:#b8c6d8}
    .admin-ui .admin-avatar,.admin-ui .sidebar-brand-mark{background:var(--admin-primary);box-shadow:0 4px 12px #06255233}
    .admin-ui .sidebar-nav a[aria-current="page"],.admin-ui .sidebar-nav-toggle[aria-current="page"]{background:var(--admin-primary);box-shadow:0 6px 16px #06255233}
    .admin-ui .admin-add-book-button,.admin-ui .book-workflow-card .button,.admin-ui .wp-publish-actions .button-primary-submit,.admin-ui [style*="background:#1760dc"]{background:var(--admin-primary)!important}
    .admin-ui .admin-add-book-button:hover,.admin-ui .book-workflow-card .button:hover,.admin-ui .wp-publish-actions .button-primary-submit:hover{background:var(--admin-primary-hover)!important}
    .admin-ui .create-book-heading-icon{background:linear-gradient(135deg,#edf2f8,#e1e9f2);color:var(--admin-primary);box-shadow:0 6px 16px #06255212}
    .admin-ui .create-book-card-heading svg,.admin-ui .admin-dashboard-card-icon,.admin-ui .dash-kpi-blue{color:var(--admin-primary)}
    .admin-ui .admin-dashboard-card-icon,.admin-ui .dash-kpi-blue{background:var(--admin-primary-soft)}
    .admin-ui .create-book-fields input:focus,.admin-ui .create-book-fields select:focus,.admin-ui .create-book-page .contributor-card input:focus,.admin-ui .create-book-page .contributor-card textarea:focus,.admin-ui #cover_alt_text:focus,.admin-ui .tags-field:focus-within{border-color:var(--admin-primary);box-shadow:0 0 0 3px #123b701a}
    .admin-ui .cover-dropzone:hover,.admin-ui .cover-dropzone.is-dragging{border-color:var(--admin-primary);background:var(--admin-primary-soft)}
    .admin-ui .cover-dropzone svg,.admin-ui .book-workflow-step-label,.admin-ui .chapter-row-details>summary,.admin-ui .dash-legend,.admin-ui .book-modal-head h2 svg{color:var(--admin-primary)}
    .admin-ui .choose-file-pill{background:var(--admin-primary-soft);color:var(--admin-primary)}
    .admin-ui .book-workflow-nav a:hover,.admin-ui .book-workflow-nav a[aria-current="step"]{border-color:var(--admin-primary-muted);background:var(--admin-primary-soft);color:var(--admin-primary)}
    .admin-ui .dash-bar-chapters{background:#b8c6d8}
    .admin-ui .dash-bar-published{background:var(--admin-primary)}
    .admin-ui .pagination li.active span{background:var(--admin-primary);border-color:var(--admin-primary)}
    .admin-ui .pagination li a:hover,.admin-ui .dash-icon-btn:hover,.admin-ui .sidebar-toggle:hover{background:var(--admin-primary-soft);border-color:var(--admin-primary-muted)}
    .admin-ui .tag-chip-remove:hover{background:var(--admin-primary)}
    .admin-ui .sidebar-toggle:focus-visible{outline-color:#123b7055}
    .login-ui .login-form-kicker,.login-ui .login-register a{color:var(--admin-primary)}
    .login-ui .login-form input:not([type=checkbox]):focus{border-color:var(--admin-primary);outline-color:#123b701a}
    .login-ui .login-remember input{accent-color:var(--admin-primary)}
    .login-ui .login-submit{background:linear-gradient(100deg,#062552,#123b70);box-shadow:0 8px 18px #06255230}
    .login-ui .login-submit:hover{background:var(--admin-primary-hover)}
    .sidebar-divider{height:1px;margin:8px 6px;background:#ffffff1c}
    .dash-quick-bar{display:flex;flex-wrap:wrap;gap:10px;margin:0 0 18px}
    .dash-quick-link{display:inline-flex;align-items:center;gap:8px;padding:9px 14px;border:1px solid #dbe4f3;border-radius:10px;background:#fff;color:#12294e;font-size:13px;font-weight:700;text-decoration:none;box-shadow:0 3px 10px #17386a07;transition:border-color .15s,background .15s}
    .dash-quick-link:hover{border-color:#9bb6df;background:#f4f8ff}
    .dash-quick-link svg{width:16px;height:16px;color:var(--admin-primary)}
    .dash-step-hint{display:block;margin-top:3px;font-size:12px;color:#5b708f}
    .dash-analytics-panel{margin:20px 0 0;border:1px solid #dbe4f3;border-radius:13px;background:#fff;box-shadow:0 6px 18px #17386a08;overflow:hidden}
    .dash-analytics-panel>summary{display:flex;align-items:center;justify-content:space-between;padding:14px 20px;cursor:pointer;font-size:14px;font-weight:700;color:#10294f;list-style:none}
    .dash-analytics-panel>summary::-webkit-details-marker{display:none}
    .dash-analytics-panel[open]>summary{border-bottom:1px solid #edf2f9;background:#f8fbff}
    .dash-analytics-body{padding:18px 20px}
    .dash-analytics-body .dash-charts-grid{margin:0}
    .wizard-stepper{display:flex;flex-wrap:wrap;align-items:center;gap:8px;margin:0 0 18px;padding:12px 16px;border:1px solid #dbe4f3;border-radius:12px;background:#fff}
    .wizard-step{display:inline-flex;align-items:center;gap:8px;padding:6px 12px;border-radius:99px;font-size:13px;font-weight:600;color:#647894;background:#f4f7fc}
    .wizard-step.is-current{background:#e9eff7;color:#123b70;font-weight:700}
    .wizard-step-num{display:inline-grid;place-items:center;width:20px;height:20px;border-radius:50%;background:#d6e0ee;color:#12294e;font-size:11px;font-weight:800}
    .wizard-step.is-current .wizard-step-num{background:#123b70;color:#fff}
    .wizard-arrow{color:#9aa8bd;font-weight:700}
    .setup-step-badge{display:inline-block;margin-left:8px;padding:2px 8px;border-radius:99px;font-size:11px;font-weight:700;vertical-align:middle}
    .setup-step-badge.done{background:#eaf8ef;color:#1c7c46}
    .setup-step-badge.pending{background:#fff4e2;color:#b26a0c}
    .setup-step-badge.optional{background:#eef2f7;color:#526174}
    .outline-card{margin:0 0 20px;padding:20px 24px}
    .outline-card-head{display:flex;flex-wrap:wrap;align-items:center;justify-content:space-between;gap:12px;margin:0 0 14px}
    .outline-card-head h2{margin:0;font-size:18px}
    .outline-filter{display:flex;align-items:center;flex-wrap:wrap;gap:8px;margin:0}
    .outline-filter label{display:inline;margin:0;color:#526174;font-size:13px;font-weight:700;white-space:nowrap}
    .outline-filter select{width:auto;min-width:240px;max-width:360px;height:40px;padding:7px 34px 7px 12px;border:1px solid #cfd9e8;border-radius:8px;background:#fff;color:#172d4e;font-size:14px}
    .outline-filter .button{padding:8px 12px;font-size:13px;line-height:1.2;border-radius:8px;white-space:nowrap}
    @media(max-width:680px){.outline-filter{width:100%}.outline-filter select{flex:1;min-width:0;max-width:none}.outline-card-head{align-items:flex-start}}
    .creation-preview-pill{display:inline-flex;align-items:center;gap:8px;margin-top:8px;padding:7px 12px;border:1px solid #bfd3f2;border-radius:8px;background:#eef5ff;color:#123b70;font-size:13px;font-weight:600}
    .compact-bar-actions{display:flex;align-items:center;gap:6px;flex-wrap:wrap;margin:0}
    .compact-bar-actions .button,.compact-bar-actions button{padding:5px 10px;font-size:12px;line-height:1.2;border-radius:7px;white-space:nowrap}
    .dash-help-wrap{position:relative;display:inline-flex;align-items:center;gap:10px}
    .dash-help-btn{display:inline-grid;place-items:center;width:26px;height:26px;padding:0;border:1px solid #cbd7e9;border-radius:50%;background:#fff;color:#174a78;font-size:13px;font-weight:800;line-height:1;cursor:pointer}
    .dash-help-btn:hover,.dash-help-btn[aria-expanded="true"]{background:#eef4ff;border-color:#9bb6df;color:#123b70}
    .dash-help-popover{position:absolute;top:calc(100% + 8px);left:0;z-index:30;width:max-content;max-width:calc(100vw - 40px);padding:10px 14px;border:1px solid #d5deef;border-radius:12px;background:#fff;box-shadow:0 12px 30px rgba(16,41,79,.14)}
    .dash-help-popover[hidden]{display:none}
    .dash-help-popover .wizard-stepper{margin:0;padding:0;border:0;background:transparent}
    .autosave-banner{display:flex;flex-wrap:wrap;align-items:center;justify-content:space-between;gap:10px;margin:0 0 16px;padding:11px 15px;border:1px solid #9ec2ff;border-radius:10px;background:#eef5ff;color:#10294f;font-size:13px}
    .autosave-status{display:inline-block;margin-left:10px;font-size:12px;color:#526174;font-weight:600}
    .book-subtitle-control{display:flex;align-items:center;gap:8px;min-width:0}.book-subtitle-text{flex:1;min-width:0}.book-subtitle-color-picker{display:flex;flex:0 0 auto;align-items:center;gap:6px}.create-book-fields .book-subtitle-color-picker input[type="color"]{width:44px;min-width:44px;height:41px;padding:4px;cursor:pointer}.book-subtitle-color-default{height:41px;padding:0 10px!important;border:1px solid #cfd9e8!important;border-radius:8px!important;background:#fff!important;color:#405a80!important;font-size:12px!important;font-weight:700!important;white-space:nowrap}.book-subtitle-color-default:hover{background:#f3f6fb!important}.book-subtitle-help{display:block;margin-top:5px;color:#607493;font-size:12px}
    </style>
    @if(request()->routeIs('admin.books.edit', 'admin.books.materials.edit', 'admin.nodes.create', 'admin.nodes.edit'))
        @vite(['resources/js/admin-editor.ts'])
    @endif
    @if(request()->routeIs('admin.books.create', 'admin.books.details.edit', 'admin.books.edit', 'admin.nodes.create', 'admin.nodes.edit'))
        @vite(['resources/js/contributor-fields.ts'])
    @endif
</head>
@php($isAdminPage = request()->routeIs('admin.*'))
<body class="{{ $isAdminPage ? 'admin-ui' : (request()->routeIs('login') ? 'login-ui' : '') }}">
@unless($isAdminPage || request()->routeIs('login'))
<header class="site-header">
        <a href="{{ route('home') }}">RASA Ebooks · Publishing</a>
    <nav>
        @auth
            @if(auth()->user()->is_admin)<a href="{{ route('admin.index') }}">Admin</a>@endif
            <form method="post" action="{{ route('logout') }}">@csrf<button type="submit">Sign out</button></form>
        @else
            <a href="{{ route('auth.google.redirect') }}">Continue with Google</a>
        @endauth
    </nav>
</header>
@endunless
@if($isAdminPage)
<div class="admin-shell">
    <aside class="admin-sidebar" id="admin-sidebar" aria-label="Publishing navigation">
        <div class="sidebar-header">
            <a class="sidebar-brand" href="{{ route('admin.index') }}">
                <span class="sidebar-brand-mark" aria-hidden="true"><svg viewBox="0 0 40 40" fill="none"><path d="M4 10.5c5.8-2 11.1-.7 16 3.2v21c-4.9-3.9-10.2-5.2-16-3.2v-21Z" stroke="currentColor" stroke-width="2.6" stroke-linejoin="round"/><path d="M36 10.5c-5.8-2-11.1-.7-16 3.2v21c4.9-3.9 10.2-5.2 16-3.2v-21Z" stroke="currentColor" stroke-width="2.6" stroke-linejoin="round"/><path d="M8 15v11m24-11v11" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"/></svg></span>
                <span><strong>RASA Ebooks</strong><small>Publishing</small></span>
            </a>
            <button class="sidebar-close-toggle" type="button" aria-controls="admin-sidebar" aria-expanded="true" aria-label="Hide sidebar" title="Hide sidebar">
                <svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="m6 6 12 12M18 6 6 18" stroke="currentColor" stroke-width="2" stroke-linecap="round"/></svg>
            </button>
        </div>
        @php($booksNavActive = request()->routeIs('admin.books.create', 'admin.books.details.*', 'admin.books.workflow', 'admin.books.materials.*', 'admin.books.preview', 'admin.books.history'))
        @php($chaptersNavActive = request()->routeIs('admin.chapters.*', 'admin.books.edit', 'admin.nodes.*'))
        <nav class="sidebar-nav">
            <a href="{{ route('admin.index') }}" @if(request()->routeIs('admin.index')) aria-current="page" @endif>
                <svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><rect x="3.5" y="3.5" width="7" height="7" rx="1.5" stroke="currentColor" stroke-width="1.8"/><rect x="13.5" y="3.5" width="7" height="7" rx="1.5" stroke="currentColor" stroke-width="1.8"/><rect x="3.5" y="13.5" width="7" height="7" rx="1.5" stroke="currentColor" stroke-width="1.8"/><rect x="13.5" y="13.5" width="7" height="7" rx="1.5" stroke="currentColor" stroke-width="1.8"/></svg>
                <span>Dashboard</span>
            </a>
            <a href="{{ route('admin.books.create') }}" @if($booksNavActive) aria-current="page" @endif>
                <svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M5 4.5c3-.9 5.3-.4 7 1.2v14c-1.7-1.6-4-2.1-7-1.2v-14Zm14 0c-3-.9-5.3-.4-7 1.2v14c1.7-1.6 4-2.1 7-1.2v-14Z" stroke="currentColor" stroke-width="1.8" stroke-linejoin="round"/></svg>
                <span>Create Book</span>
            </a>
            <a href="{{ route('admin.chapters.index') }}" @if($chaptersNavActive) aria-current="page" @endif>
                <svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M7 3.5h7l4.5 4.5V20.5a1 1 0 0 1-1 1H7a1 1 0 0 1-1-1v-16a1 1 0 0 1 1-1Z" stroke="currentColor" stroke-width="1.8" stroke-linejoin="round"/><path d="M9.5 11.5h5M9.5 15h5M9.5 8h2.5" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"/></svg>
                <span>Add Chapters</span>
            </a>
            <a href="{{ route('admin.seo.categories.index') }}" @if(request()->routeIs('admin.seo.*')) aria-current="page" @endif>
                <svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><circle cx="11" cy="11" r="6.5" stroke="currentColor" stroke-width="1.8"/><path d="m19.5 19.5-3.8-3.8" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"/></svg>
                <span>Category SEO</span>
            </a>
            <a href="{{ route('admin.readers.index') }}" @if(request()->routeIs('admin.readers.*')) aria-current="page" @endif>
                <svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><circle cx="9" cy="8.5" r="3.2" stroke="currentColor" stroke-width="1.8"/><path d="M3.5 19c.6-3.2 2.8-5 5.5-5s4.9 1.8 5.5 5" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"/><circle cx="17" cy="9.5" r="2.4" stroke="currentColor" stroke-width="1.8"/><path d="M16.5 14.5c2 0 3.7 1.4 4.2 3.8" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"/></svg>
                <span>Readers</span>
            </a>
            <a href="{{ route('admin.publisher-settings.edit') }}" @if(request()->routeIs('admin.publisher-settings.*')) aria-current="page" @endif>
                <svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M12 3.5v2m0 13v2M3.5 12h2m13 0h2M6 6l1.4 1.4m9.2 9.2L18 18m0-12-1.4 1.4m-9.2 9.2L6 18" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"/><circle cx="12" cy="12" r="3.6" stroke="currentColor" stroke-width="1.8"/></svg>
                <span>Settings</span>
            </a>
            <div class="sidebar-divider" aria-hidden="true"></div>
            <a href="{{ url('/books') }}" target="_blank" rel="noreferrer">
                <svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M3.5 6.5a2 2 0 0 1 2-2h4.2l2 2h6.8a2 2 0 0 1 2 2v9a2 2 0 0 1-2 2h-13a2 2 0 0 1-2-2v-11Z" stroke="currentColor" stroke-width="1.8" stroke-linejoin="round"/></svg>
                <span>View Library</span>
            </a>
        </nav>
        @php($adminUser = auth()->user())
        @php($adminInitials = strtoupper(substr((string) ($adminUser?->name ?: 'RA'), 0, 2)))
        <div class="sidebar-footer">
            <div class="sidebar-user-trigger" style="cursor:default">
                <span class="sidebar-user-avatar" aria-hidden="true">{{ $adminInitials }}</span>
                <span class="sidebar-user-meta">
                    <strong>{{ $adminUser?->name ?: 'RASA Admin' }}</strong>
                    <small>{{ $adminUser?->email ?: ($adminUser?->username ?: 'admin') }}</small>
                </span>
            </div>
            <form method="post" action="{{ route('logout') }}" style="margin-top:8px">@csrf<button class="sidebar-signout" type="submit">Sign out</button></form>
        </div>
    </aside>
    <main class="admin-main">
        <button class="sidebar-toggle sidebar-open-toggle" type="button" aria-controls="admin-sidebar" aria-expanded="true" aria-label="Show sidebar">
            <svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M4 6h16M4 12h16M4 18h16" stroke="currentColor" stroke-width="2" stroke-linecap="round"/><path d="M9 4v16" stroke="currentColor" stroke-width="1.5" stroke-linecap="round"/></svg>
            <span>Show sidebar</span>
        </button>
        @if(session('status'))<div class="alert" role="status">{{ session('status') }}</div>@endif
        @if($errors->has('publish'))<div class="alert error" role="alert">{{ $errors->first('publish') }}</div>@endif
        @yield('content')
    </main>
</div>
@else
<main>
    @if(session('status'))<div class="alert" role="status">{{ session('status') }}</div>@endif
    @yield('content')
</main>
@endif
@if($isAdminPage)
<script>
    document.addEventListener('DOMContentLoaded', function () {
        var sidebarCloseToggle = document.querySelector('.sidebar-close-toggle');
        var sidebarOpenToggle = document.querySelector('.sidebar-open-toggle');
        var adminShell = document.querySelector('.admin-shell');
        document.querySelectorAll('.sidebar-nav-toggle, .sidebar-user-trigger').forEach(function (trigger) {
            trigger.addEventListener('click', function () {
                var targetId = trigger.getAttribute('aria-controls');
                var panel = targetId ? document.getElementById(targetId) : null;
                if (!panel) return;
                var expanded = trigger.getAttribute('aria-expanded') === 'true';
                trigger.setAttribute('aria-expanded', expanded ? 'false' : 'true');
                panel.hidden = expanded;
            });
        });
        if (sidebarCloseToggle && sidebarOpenToggle && adminShell) {
            sidebarCloseToggle.addEventListener('click', function () {
                adminShell.classList.add('sidebar-hidden');
                sidebarCloseToggle.setAttribute('aria-expanded', 'false');
                sidebarOpenToggle.setAttribute('aria-expanded', 'false');
            });
            sidebarOpenToggle.addEventListener('click', function () {
                adminShell.classList.remove('sidebar-hidden');
                sidebarCloseToggle.setAttribute('aria-expanded', 'true');
                sidebarOpenToggle.setAttribute('aria-expanded', 'true');
            });
        }

        document.querySelectorAll('[data-tags-input]').forEach(function (box) {
            var hidden = box.querySelector('[data-tags-hidden]');
            var list = box.querySelector('[data-tags-list]');
            var entry = box.querySelector('[data-tags-entry]');
            if (!hidden || !list || !entry) return;

            function parse(raw) {
                var seen = {};
                return String(raw || '').split(/[,;\r\n]+/).map(function (t) { return t.trim(); }).filter(function (t) {
                    if (!t) return false;
                    var key = t.toLowerCase();
                    if (seen[key]) return false;
                    seen[key] = true;
                    return true;
                });
            }

            var tags = parse(hidden.value);

            function sync() {
                hidden.value = tags.join(', ');
                list.innerHTML = '';
                tags.forEach(function (tag, index) {
                    var chip = document.createElement('span');
                    chip.className = 'tag-chip';
                    var label = document.createElement('span');
                    label.textContent = tag;
                    var btn = document.createElement('button');
                    btn.type = 'button';
                    btn.className = 'tag-chip-remove';
                    btn.setAttribute('aria-label', 'Remove ' + tag);
                    btn.textContent = '×';
                    btn.addEventListener('click', function () {
                        tags.splice(index, 1);
                        sync();
                    });
                    chip.append(label, btn);
                    list.append(chip);
                });
            }

            function commitEntry() {
                var incoming = parse(entry.value);
                if (!incoming.length) return;
                tags = parse(tags.concat(incoming).join(', '));
                entry.value = '';
                sync();
            }

            entry.addEventListener('keydown', function (event) {
                if (event.key === ',' || event.key === 'Enter') {
                    event.preventDefault();
                    commitEntry();
                } else if (event.key === 'Backspace' && entry.value === '' && tags.length) {
                    tags.pop();
                    sync();
                }
            });
            entry.addEventListener('input', function () {
                if (/[,;\r\n]/.test(entry.value)) commitEntry();
            });
            entry.addEventListener('blur', commitEntry);
            var form = box.closest('form');
            if (form) form.addEventListener('submit', commitEntry);
            sync();
        });

        var input = document.getElementById('cover_image');
        var dropzone = document.querySelector('.cover-dropzone');
        var illustration = document.querySelector('.cover-illustration');
        var placeholder = document.querySelector('.cover-dropzone-placeholder');
        var preview = document.querySelector('.cover-preview-image');
        if (!input || !dropzone || !preview) return;

        function showPreview(file) {
            if (!file || !file.type.startsWith('image/')) return;
            preview.src = URL.createObjectURL(file);
            preview.style.display = 'block';
            if (illustration) {
                var svg = illustration.querySelector('svg');
                if (svg) svg.style.display = 'none';
            }
            if (placeholder) {
                placeholder.style.display = 'none';
            }
        }

        input.addEventListener('change', function () {
            showPreview(input.files && input.files[0]);
        });
        ['dragenter', 'dragover'].forEach(function (eventName) {
            dropzone.addEventListener(eventName, function (event) {
                event.preventDefault();
                dropzone.classList.add('is-dragging');
            });
        });
        ['dragleave', 'drop'].forEach(function (eventName) {
            dropzone.addEventListener(eventName, function (event) {
                event.preventDefault();
                dropzone.classList.remove('is-dragging');
            });
        });
        dropzone.addEventListener('drop', function (event) {
            var file = event.dataTransfer && event.dataTransfer.files[0];
            if (!file) return;
            var transfer = new DataTransfer();
            transfer.items.add(file);
            input.files = transfer.files;
            showPreview(file);
        });
    });

    (function initAdminFormAutosave() {
        var main = document.querySelector('main.admin-main');
        if (!main || !window.localStorage) return;

        try {
            var pendingClearKey = window.sessionStorage ? window.sessionStorage.getItem('rasa-admin-pending-clear') : null;
            if (pendingClearKey) {
                if (main.querySelector('.alert[role="status"]')) {
                    window.localStorage.removeItem(pendingClearKey);
                }
                window.sessionStorage.removeItem('rasa-admin-pending-clear');
            }
        } catch (e) {}

        var params = new URLSearchParams(window.location.search);
        var scopeParam = params.get('parent_id') ? ('?parent_id=' + params.get('parent_id')) : '';
        var forms = Array.from(main.querySelectorAll('form')).filter(function (form) {
            var method = (form.getAttribute('method') || 'get').toLowerCase();
            if (method === 'get') return false;
            return form.querySelector('input:not([type="hidden"]):not([type="submit"]):not([type="file"]), textarea, select') !== null;
        });
        if (!forms.length) return;

        var hasServerValidationError = Boolean(main.querySelector('.alert.error[role="alert"]'));
        var dirtyForms = new Set();
        var submitting = false;

        window.addEventListener('beforeunload', function (event) {
            if (dirtyForms.size > 0 && !submitting) {
                event.preventDefault();
                event.returnValue = '';
            }
        });

        forms.forEach(function (form, formIndex) {
            var storageKey = 'rasa-admin-draft:' + window.location.pathname + scopeParam + '#' + (form.id || formIndex);
            var statusEl = document.createElement('span');
            statusEl.className = 'autosave-status';
            var submitBtn = form.querySelector('button[type="submit"]:not([form])');
            if (submitBtn && submitBtn.parentElement) {
                submitBtn.parentElement.appendChild(statusEl);
            }

            function captureFields() {
                var data = {};
                Array.from(form.elements).forEach(function (el) {
                    if (!el.name || el.name === '_token' || el.name === '_method' || el.type === 'file' || el.disabled) return;
                    if (el.type === 'checkbox' || el.type === 'radio') {
                        data[el.name + '::' + (el.value || 'on')] = el.checked ? '1' : '0';
                    } else {
                        data[el.name] = el.value;
                    }
                });
                return data;
            }

            var initialSnapshot = JSON.stringify(captureFields());
            var saveTimer = null;

            function persistDraft() {
                try {
                    var current = captureFields();
                    if (JSON.stringify(current) === initialSnapshot) {
                        dirtyForms.delete(form);
                        window.localStorage.removeItem(storageKey);
                        statusEl.textContent = '';
                        return;
                    }
                    window.localStorage.setItem(storageKey, JSON.stringify({
                        savedAt: Date.now(),
                        fields: current,
                    }));
                    dirtyForms.add(form);
                    var now = new Date();
                    statusEl.textContent = 'Draft auto-saved (' + now.toLocaleTimeString([], { hour: '2-digit', minute: '2-digit', second: '2-digit' }) + ')';
                } catch (e) {}
            }

            function scheduleSave() {
                dirtyForms.add(form);
                if (saveTimer) window.clearTimeout(saveTimer);
                saveTimer = window.setTimeout(persistDraft, 1200);
            }

            if (!hasServerValidationError) {
                try {
                    var rawDraft = window.localStorage.getItem(storageKey);
                    if (rawDraft) {
                        var parsed = JSON.parse(rawDraft);
                        if (parsed && parsed.fields && JSON.stringify(parsed.fields) !== initialSnapshot) {
                            Array.from(form.elements).forEach(function (el) {
                                if (!el.name || el.name === '_token' || el.name === '_method' || el.type === 'file' || el.disabled) return;
                                if (el.type === 'checkbox' || el.type === 'radio') {
                                    var key = el.name + '::' + (el.value || 'on');
                                    if (Object.prototype.hasOwnProperty.call(parsed.fields, key)) {
                                        el.checked = parsed.fields[key] === '1';
                                    }
                                } else if (Object.prototype.hasOwnProperty.call(parsed.fields, el.name)) {
                                    el.value = parsed.fields[el.name];
                                    if (el.tagName === 'SELECT') {
                                        el.dispatchEvent(new Event('change', { bubbles: true }));
                                    }
                                    if (el.hasAttribute('data-rich-text-editor')) {
                                        el.dataset.restoredDraft = '1';
                                        el.dispatchEvent(new Event('rasa:sync-editor'));
                                    }
                                }
                            });
                            dirtyForms.add(form);
                            var savedTime = parsed.savedAt ? new Date(parsed.savedAt).toLocaleTimeString([], { hour: '2-digit', minute: '2-digit' }) : '';
                            var banner = document.createElement('div');
                            banner.className = 'autosave-banner';
                            banner.innerHTML = '<span><strong>Unsaved draft recovered</strong>' + (savedTime ? ' from ' + savedTime : '') + '. Click Save to permanently store it in the database.</span>';
                            var discardBtn = document.createElement('button');
                            discardBtn.type = 'button';
                            discardBtn.className = 'button secondary';
                            discardBtn.style.cssText = 'padding:6px 12px;font-size:12px';
                            discardBtn.textContent = 'Discard Draft';
                            discardBtn.addEventListener('click', function () {
                                window.localStorage.removeItem(storageKey);
                                dirtyForms.delete(form);
                                window.location.reload();
                            });
                            banner.appendChild(discardBtn);
                            form.prepend(banner);
                            statusEl.textContent = 'Recovered unsaved draft';
                        }
                    }
                } catch (e) {}
            }

            form.addEventListener('input', scheduleSave);
            form.addEventListener('change', scheduleSave);
            form.addEventListener('rasa:editor-dirty', scheduleSave);
            form.addEventListener('submit', function () {
                submitting = true;
                dirtyForms.delete(form);
                if (saveTimer) window.clearTimeout(saveTimer);
                try {
                    if (window.sessionStorage) {
                        window.sessionStorage.setItem('rasa-admin-pending-clear', storageKey);
                    }
                } catch (e) {}
            });
        });
    })();
</script>
@endif
</body>
</html>
