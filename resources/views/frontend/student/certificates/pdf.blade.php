<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <title>{{ $title }}</title>
    <style>
        @page {
            margin: 28px;
        }

        body {
            font-family: DejaVu Sans, sans-serif;
            color: #1e293b;
            text-align: center;
            margin: 0;
            padding: 0;
        }

        .certificate {
            border: 6px solid #4f46e5;
            padding: 46px 52px;
            min-height: 430px;
        }

        .inner-border {
            border: 1px solid #c7d2fe;
            padding: 30px 36px;
        }

        .brand {
            font-size: 12px;
            letter-spacing: 3px;
            text-transform: uppercase;
            color: #6366f1;
            margin-bottom: 18px;
        }

        h1 {
            color: #312e81;
            font-size: 32px;
            line-height: 1.25;
            margin: 0 0 20px;
        }

        .student {
            font-size: 24px;
            font-weight: bold;
            color: #0f172a;
            margin: 8px 0 4px;
        }

        .course {
            font-size: 16px;
            color: #4338ca;
            margin: 0 0 22px;
        }

        .body {
            font-size: 14px;
            line-height: 1.7;
            color: #334155;
        }

        .body p {
            margin: 0 0 10px;
        }

        .meta {
            margin-top: 40px;
            width: 100%;
            border-top: 1px solid #e2e8f0;
            padding-top: 16px;
            font-size: 11px;
            color: #475569;
        }

        .meta td {
            vertical-align: top;
            text-align: left;
            width: 33%;
            padding-right: 12px;
        }

        .meta .label {
            display: block;
            font-size: 9px;
            text-transform: uppercase;
            letter-spacing: 1px;
            color: #94a3b8;
            margin-bottom: 3px;
        }

        .signature {
            text-align: center;
        }
    </style>
</head>
<body>
    <div class="certificate">
        <div class="inner-border">
            <div class="brand">{{ setting('site_name', config('app.name', 'Course Market')) }}</div>

            <h1>{{ $title }}</h1>

            <div class="student">{{ $studentName }}</div>
            <div class="course">{{ $courseName }}</div>

            <div class="body">{!! $body !!}</div>

            <table class="meta">
                <tr>
                    <td>
                        <span class="label">{{ __('lms_learning.fields.issued_at') }}</span>
                        {{ $issuedAt }}
                    </td>
                    <td>
                        <span class="label">{{ __('lms_learning.fields.certificate_number') }}</span>
                        {{ $number }}
                    </td>
                    <td class="signature">
                        <span class="label">{{ __('lms_learning.fields.signature_name') }}</span>
                        {{ $signatureName }}
                    </td>
                </tr>
            </table>
        </div>
    </div>
</body>
</html>
