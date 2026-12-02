@props(['channel'])
<span @class([
    'px-2.5 py-0.5 rounded-full text-[12px] font-semibold',
    'bg-primary-50 text-primary-600' => $channel->isDiTempat(),
    'bg-success-50 text-success-700' => ! $channel->isDiTempat(),
])>{{ $channel->nama_channel }}</span>
