<?php

use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

new #[Layout('layouts.seller')] #[Title('Notifikasi')] class extends Component {
}; ?>

<div>
    <livewire:pages::notifications.list audience="seller" />
</div>