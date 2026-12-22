{{-- Small additions shared by the four booking pages. Expects: $scope --}}
#{{ $scope }} .monogram{display:grid;place-items:center;width:48px;height:48px;border-radius:12px;background:#f0eaff;color:var(--purple);font-weight:900;flex-shrink:0}
#{{ $scope }} .stage.pending .dot{background:#f0f0f5;color:#8d91a0}
#{{ $scope }} .answers{display:flex;flex-wrap:wrap;gap:8px;margin-top:14px}
#{{ $scope }} .answers span{font-size:10px;color:var(--muted);background:#f6f5fb;border-radius:8px;padding:6px 9px}
#{{ $scope }} .answers b{color:var(--navy)}
#{{ $scope }} .status.tone-amber{color:#a96a08;background:#fff4e2}
#{{ $scope }} .status.tone-purple{color:var(--purple);background:#f2effa}
#{{ $scope }} .status.tone-green{color:#16865b;background:#eaf7f0}
#{{ $scope }} .status.tone-red{color:#c44d52;background:#fdeced}
#{{ $scope }} .info-directions{display:inline-block;padding:7px 0;font-size:11px;font-weight:800;color:var(--purple)}
#{{ $scope }} .info-directions:hover{text-decoration:underline}
