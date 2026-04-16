@component('mail::message')
# New Workorder

Thank you for using our application!
{{-- New Workorder no {{$wo->id}} has issued --}}
New Workorder no has issued

@component('mail::button', ['url' => ''])
Button Text
@endcomponent

Thanks,<br>
MOI-Forensic Lab Maintenance
@endcomponent