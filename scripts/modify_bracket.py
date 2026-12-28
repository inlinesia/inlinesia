import pathlib

p = r'C:\damai\coding\inlinesia/resources/views/verified/events/race/bracket.blade.php'
content = pathlib.Path(p).read_text()

old_timer_input = '''                                                             @if ($currentSystem === 'timer')
                                                                 <input type="text" class="slot-time-input" id="time-{{ $slot['entry_id'] }}" name="entries[{{ $slot['entry_id'] }}][time]" value="{{ $slot['time'] }}" placeholder="Waktu" aria-label="Waktu {{ $slot['name'] }}" tabindex="-1">
                                                             @endif'''

new_timer_input = '''                                                             @if ($currentSystem === 'timer')
                                                                 <div class="bracket-time-inputs">
                                                                     <input type="text" class="slot-time-input" id="time-hour-{{ $slot['entry_id'] }}" name="entries[{{ $slot['entry_id'] }}][hour]" value="" placeholder="Jam" aria-label="Jam {{ $slot['name'] }}">
                                                                     <input type="text" class="slot-time-input" id="time-minute-{{ $slot['entry_id'] }}" name="entries[{{ $slot['entry_id'] }}][minute]" value="" placeholder="Menit" aria-label="Menit {{ $slot['name'] }}">
                                                                     <input type="text" class="slot-time-input" id="time-second-{{ $slot['entry_id'] }}" name="entries[{{ $slot['entry_id'] }}][second]" value="" placeholder="Detik" aria-label="Detik {{ $slot['name'] }}">
                                                                     <input type="text" class="slot-time-input" id="time-millisecond-{{ $slot['entry_id'] }}" name="entries[{{ $slot['entry_id'] }}][millisecond]" value="" placeholder="Milidetik" aria-label="Milidetik {{ $slot['name'] }}">
                                                                 </div>
'''
if old_timer_input in content:
    content = content.replace(old_timer_input, new_timer_input)
    print('replaced timer input block')
else:
    print('not found')

old_active_time = "                 activeTime = slot.querySelector('input[name$=\"[time]\"]');"
new_active_time = "                 activeTime = slot.querySelector('input[id^=time-]');"
if old_active_time in content:
    content = content.replace(old_active_time, new_active_time)
    print('updated activeTime selector')
else:
    print('activeTime not found')

with open(p, 'w', encoding='utf-8') as f:
    f.write(content)
