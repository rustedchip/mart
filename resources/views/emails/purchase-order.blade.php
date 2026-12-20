@component('mail::message')
{{ $mail_data->greeting }}

{{ $mail_data->body }}

@if (!empty($mail_data->message))
{{ $mail_data->message }}
@endif

{{ $mail_data->regards }}
@endcomponent
