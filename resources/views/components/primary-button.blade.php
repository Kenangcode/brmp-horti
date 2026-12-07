<button {{ $attributes->merge(['type' => 'submit', 'class' => 'inline-flex items-center justify-center min-h-10 px-4 py-2 bg-brandGreen border border-transparent rounded-lg font-semibold text-sm text-white hover:bg-brandGreen/90 focus:outline-none focus:ring-2 focus:ring-brandGreen focus:ring-offset-2 transition ease-in-out duration-150']) }}>
    {{ $slot }}
</button>
