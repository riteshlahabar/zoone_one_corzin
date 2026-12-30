{{-- Text a store formatted itself (StoreDescription::html()), in .abouttext. Included inside the page's own <style>.
     Expects: $scope (optional, the page's own #id; else the store page) --}}
@php($scope ??= '#storeProfile')
{{ $scope }} .abouttext{margin:0 0 16px;font-size:13px;line-height:1.8;color:var(--muted);overflow-wrap:anywhere}
{{ $scope }} .abouttext p,{{ $scope }} .abouttext ul,{{ $scope }} .abouttext ol{margin:0 0 10px}
{{ $scope }} .abouttext>:last-child{margin-bottom:0}
{{ $scope }} .abouttext p:empty{display:none}
{{ $scope }} .abouttext h3{margin:14px 0 6px;font-family:var(--font-display);font-size:15px;color:var(--navy)}
{{ $scope }} .abouttext>h3:first-child{margin-top:0}
{{ $scope }} .abouttext :is(ul,ol){padding-left:22px}
{{ $scope }} .abouttext ul{list-style:disc}
{{ $scope }} .abouttext ol{list-style:decimal}
{{ $scope }} .abouttext li{display:list-item}
{{ $scope }} .abouttext li>:is(ul,ol){margin-bottom:0}
{{ $scope }} .abouttext :is(strong,b){color:var(--navy);font-weight:700}
