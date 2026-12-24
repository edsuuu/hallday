<x-settings.layout
    active="profile.edit"
    :heading="__('Profile')"
    :subheading="__('Update your name and email address')"
>
    <form wire:submit="updateProfileInformation" class="my-6 w-full space-y-6">
        <x-forms.input wire:model="name" :label="__('Name')" type="text" required autofocus autocomplete="name" />

        <div>
            <x-forms.input wire:model="email" :label="__('Email')" type="email" required autocomplete="email" />
        </div>

        <div class="flex items-center gap-4">
            <x-forms.button variant="primary" type="submit">{{ __('Save') }}</x-forms.button>
        </div>
    </form>
</x-settings.layout>
