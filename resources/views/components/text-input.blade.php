@props(['disabled' => false])

<input @disabled($disabled) {{ $attributes->merge(['class' => 'border-gray-300 focus:border-brandGreen focus:ring-brandGreen rounded-lg shadow-sm px-3 py-2 min-h-11 text-base sm:text-sm']) }}>
