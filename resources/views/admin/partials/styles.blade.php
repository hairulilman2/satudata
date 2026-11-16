<style>
:root{--admin-muted:#718096;--admin-line:#e3eaf2;--admin-bg:#f4f7fb;}
*{box-sizing:border-box;}
body{min-height:100vh;margin:0;background:var(--admin-bg);color:#172235;font-family:Inter,"Segoe UI",sans-serif;}
.admin-shell{min-height:100vh;display:grid;grid-template-columns:240px minmax(0,1fr);}
.admin-sidebar{position:sticky;top:0;height:100vh;padding:20px 12px 14px;background:#102a4c;color:#e5edf8;display:flex;flex-direction:column;}
.admin-brand{display:block;padding:0 8px 22px;border-bottom:1px solid rgba(255,255,255,.08);text-decoration:none;}
.admin-brand strong{display:block;color:#7db5ff;font-size:19px;letter-spacing:.04em;}
.admin-brand span{display:block;margin-top:3px;color:#8190a8;font-size:11px;}
.admin-brand small{display:block;margin-top:16px;color:#60708a;font-size:9px;font-weight:700;text-transform:uppercase;}
.admin-nav-label{margin:0 12px 11px;color:#7488a8;font-size:9px;font-weight:700;text-transform:uppercase;}
.admin-nav{padding-top:16px;}
.admin-nav-group+.admin-nav-group{margin-top:21px;}
.admin-nav a{display:flex;align-items:center;gap:10px;min-height:36px;margin:2px 0;padding:0 16px;border-radius:5px;color:#b2c1d6;font-size:13px;text-decoration:none;}
.admin-nav a:hover,.admin-nav a:focus-visible,.admin-nav a[aria-current=page]{background:transparent;color:#7db5ff;text-decoration:underline;text-decoration-color:#7db5ff;text-decoration-thickness:2px;text-underline-offset:5px;}
.admin-nav-icon{width:16px;height:16px;flex:none;}
.admin-side-footer{margin-top:auto;padding:12px 8px 0;border-top:1px solid rgba(255,255,255,.08);color:#7888a2;font-size:10px;text-align:center;}
.admin-main{min-width:0;}
.admin-topbar{height:54px;padding:0 24px;background:#fff;border-bottom:1px solid var(--admin-line);display:flex;align-items:center;justify-content:space-between;gap:16px;}
.admin-topbar-title{color:#4d5c72;font-size:14px;font-weight:600;}
.admin-user{display:flex;align-items:center;gap:12px;}
.admin-profile-menu{position:relative;}
.admin-profile-menu summary{display:flex;align-items:center;gap:12px;list-style:none;cursor:pointer;}
.admin-profile-menu summary::-webkit-details-marker{display:none;}
.admin-user-copy{text-align:right;}.admin-user-copy strong,.admin-user-copy span{display:block;}.admin-user-copy strong{font-size:12px;font-weight:600;}.admin-user-copy span{margin-top:3px;color:var(--admin-muted);font-size:10px;}
.admin-profile-chevron{width:14px;height:14px;color:#64748b;transition:transform .15s;}.admin-profile-menu[open] .admin-profile-chevron{transform:rotate(180deg);}
.admin-profile-popover{position:absolute;top:calc(100% + 12px);right:-8px;z-index:40;width:192px;padding:6px 0;border:1px solid #e5e7eb;border-radius:8px;background:#fff;box-shadow:0 8px 20px rgba(16,24,40,.14);}
.admin-profile-popover a,.admin-profile-popover button{display:block;width:100%;padding:10px 14px;border:0;background:transparent;color:#526075;text-align:left;text-decoration:none;font:inherit;font-size:12px;cursor:pointer;}
.admin-profile-popover a:hover,.admin-profile-popover button:hover{background:#f5f7fa;color:#1f2937;}
.admin-main :where([class$="-table-wrap"],.entry-grid-wrap){max-width:100%;overscroll-behavior-x:contain;-webkit-overflow-scrolling:touch;scrollbar-color:#aebbd0 transparent;scrollbar-width:thin;}
.admin-pagination{display:flex;align-items:center;gap:8px;flex-wrap:wrap;}
.admin-pagination-btn{display:inline-flex;align-items:center;justify-content:center;width:30px;height:30px;border:1px solid #dfe7ef;border-radius:6px;background:#fff;color:#2459a6;font-size:16px;line-height:1;text-decoration:none;}
.admin-pagination-btn:hover{background:#eff6ff;}
.admin-pagination-btn.is-disabled{color:#a0aec0;background:#f8fafc;cursor:default;}
.admin-pagination-info{color:#718096;font-size:12px;}
.admin-action-button{display:inline-flex;align-items:center;justify-content:center;min-height:32px;padding:0 12px;border:1px solid;border-radius:7px;background:#fff;font:inherit;font-size:11px;font-weight:600;line-height:1;text-decoration:none;white-space:nowrap;cursor:pointer;transition:background .15s ease,border-color .15s ease;}
.admin-action-edit{border-color:#cfe0fb;background:#eef5ff;color:#1f6fe5;}
.admin-action-edit:hover{border-color:#a9c8f7;background:#e2eeff;}
.admin-action-delete{border-color:#f6d5d3;background:#fff3f2;color:#b42318;}
.admin-action-delete:hover{border-color:#eeb5b1;background:#ffe9e7;}
.admin-action-button:focus-visible{outline:2px solid #2864e8;outline-offset:2px;}
@media(max-width:760px){
  .admin-shell{grid-template-columns:1fr;}
  .admin-sidebar{position:static;height:auto;padding:14px 12px 10px;}
  .admin-brand{padding-bottom:12px;}
  .admin-brand small,.admin-side-footer{display:none;}
  .admin-nav{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:4px;overflow:visible;padding-top:10px;}
  .admin-nav-group{display:contents;}
  .admin-nav-label{display:none;}
  .admin-nav a{min-width:0;min-height:44px;margin:0;padding:8px 10px;border-radius:8px;background:rgba(255,255,255,.04);font-size:12px;line-height:1.3;white-space:normal;}
  .admin-nav a[aria-current=page]{background:#1b3a64;color:#fff;text-decoration:none;}
  .admin-topbar{position:sticky;top:0;z-index:20;height:56px;padding:0 16px;}
  .admin-topbar-title{overflow:hidden;text-overflow:ellipsis;white-space:nowrap;}
  .admin-profile-menu summary{min-height:44px;gap:6px;}
  .admin-user-copy{max-width:42vw;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;}
  .admin-user-copy strong,.admin-user-copy span{overflow:hidden;text-overflow:ellipsis;white-space:nowrap;}
  .admin-profile-chevron{flex:none;}
  .admin-main input:not([type=checkbox]):not([type=radio]):not([type=hidden]),.admin-main select,.admin-main textarea{min-height:44px;font-size:16px;}
}
@media(max-width:360px){.admin-topbar{padding-right:12px;padding-left:12px;}.admin-user-copy{max-width:36vw;}}
</style>
