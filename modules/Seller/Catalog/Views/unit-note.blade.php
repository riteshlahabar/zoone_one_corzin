{{-- An item from before units were chosen from a list: its text stays until a unit is picked. --}}
<div class="alert alert-light-primary mb-0 w-100" role="status" data-older-unit>
    <i class="fa-solid fa-circle-info me-1" aria-hidden="true"></i>
    Customers read <strong>{{ $this->olderUnitText() }}</strong>. Enter a quantity and a unit to replace it, or leave both empty to keep it.
</div>
