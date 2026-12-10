{{-- A warning, not a block: the purchase price is above the selling price.
     Read from the form's own figures, so it follows the last save or check. --}}
@if ($this->sellsBelowCost())
    <div class="alert alert-light-warning mb-0" role="status">
        <i class="fa-solid fa-triangle-exclamation me-1"></i>
        Your purchase price is higher than the selling price, so each sale loses money.
        You can still save — check the figures first.
    </div>
@else
    <small class="f-light">The margin (price minus purchase price) shows on your catalog list. Customers never see it.</small>
@endif
