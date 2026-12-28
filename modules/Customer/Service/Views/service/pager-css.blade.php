{{-- The pager's look on /stores (store.directory), for /services and /services/category/{category}. Expects: $scope, the page's #id. --}}
{{ $scope }} .pager{display:flex;align-items:center;justify-content:space-between;gap:14px;flex-wrap:wrap;margin-top:22px}
{{ $scope }} .pagebtn{padding:11px 16px;border:1px solid var(--line);border-radius:12px;background:var(--white);color:var(--purple);font-size:12px;font-weight:800}
{{ $scope }} .pagebtn[disabled]{opacity:.5;cursor:not-allowed;color:var(--muted)}
{{ $scope }} .pagecount{font-size:12px;color:var(--muted)}
@media(max-width:760px){
    {{ $scope }} .pager{justify-content:center}
}
