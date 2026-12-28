{{-- The .stores grid and store-card styles, shared by /stores and /search. Expects: $scope, the page's #id. --}}
{{ $scope }} .stores{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:20px}
{{ $scope }} .store{border:1px solid var(--line);border-radius:23px;background:var(--white);overflow:hidden;box-shadow:var(--shadow-sm);transition:.25s}
{{ $scope }} .store:hover{transform:translateY(-6px);box-shadow:var(--shadow)}
{{ $scope }} .cover{position:relative;height:178px;overflow:hidden;background:var(--bg)}
{{ $scope }} .cover img{width:100%;height:100%;object-fit:cover;transition:transform .5s}
{{ $scope }} .store:hover .cover img{transform:scale(1.04)}
{{ $scope }} .cover-badge{position:absolute;top:12px;left:12px;padding:8px 11px;border-radius:9px;background:var(--white);color:var(--green);font-size:10px;font-weight:800;letter-spacing:.3px}
@include('customer::store.offer-badge-css')
@include('customer::shell.card-link-css')
{{ $scope }} .store-content{padding:18px}
{{ $scope }} .store-heading{display:flex;align-items:flex-start;gap:10px}
{{ $scope }} .storelogo{flex:0 0 40px;width:40px;height:40px;border-radius:11px;object-fit:cover;border:1px solid var(--line);background:var(--purple-soft);color:var(--purple);display:grid;place-items:center;font-weight:900;font-size:16px}
{{ $scope }} .store-heading h3{font-family:var(--font-display);font-size:16px;letter-spacing:-.35px;color:var(--navy);margin:1px 0 5px}
{{ $scope }} .type{font-size:11px;font-weight:800;color:var(--purple)}
{{ $scope }} .statetag{margin-left:auto;padding:6px 9px;border-radius:9px;font-size:11px;font-weight:800;white-space:nowrap}
{{ $scope }} .statetag.open{background:rgba(22,134,91,.08);color:var(--green)}
{{ $scope }} .statetag.shut{background:var(--bg);color:var(--muted)}
{{ $scope }} .meta{display:flex;gap:13px;flex-wrap:wrap;margin:14px 0 0;padding-bottom:15px;border-bottom:1px solid var(--line);font-size:11px;color:var(--muted)}
{{ $scope }} .moneyline{display:flex;gap:14px;flex-wrap:wrap;padding-top:13px;font-size:12px;color:var(--muted)}
{{ $scope }} .moneyline b{color:var(--navy)}
{{ $scope }} .freefee{color:var(--green)}
{{ $scope }} .store-actions{display:flex;gap:9px;margin-top:15px}
{{ $scope }} .view{flex:1;text-align:center;padding:12px;border-radius:12px;background:var(--purple);color:var(--white);font-size:12px;font-weight:800;transition:.2s}
{{ $scope }} .view:hover{background:var(--purple2);transform:translateY(-1px)}
{{ $scope }} .direction{padding:11px 13px;border:1px solid var(--line);border-radius:12px;color:var(--purple);font-size:12px;font-weight:800}
{{ $scope }} .direction:hover{background:var(--purple-soft)}
/* A lodge's third button goes to a second line on a phone. */
{{ $scope }} .takes-rooms{flex-wrap:wrap}
{{ $scope }} .takes-rooms>a{flex:1 1 auto;text-align:center;white-space:nowrap}
@media(max-width:950px){
    {{ $scope }} .stores{grid-template-columns:1fr}
}
