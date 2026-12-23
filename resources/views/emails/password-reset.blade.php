@component('mail::message')
# استعادة كلمة المرور

استخدمي الرمز التالي لتعيين كلمة مرور جديدة. ينتهي خلال 20 دقيقة، ويُستخدم مرة واحدة فقط.

@component('mail::panel')
{{ $resetToken }}
@endcomponent

إذا لم تطلبي هذا، تجاهلي الرسالة. كلمة مرورك لن تتغير.

شكراً،<br>
{{ config('app.name') }}
@endcomponent
