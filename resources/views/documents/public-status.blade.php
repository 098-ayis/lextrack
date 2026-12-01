<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Document Status</title>
    <style>
        :root {
            color-scheme: light;
            font-family: Inter, ui-sans-serif, system-ui, -apple-system, BlinkMacSystemFont, "Segoe UI", sans-serif;
        }

        body {
            margin: 0;
            min-height: 100vh;
            background: #f8fafc;
            color: #0f172a;
        }

        main {
            width: min(100% - 2rem, 42rem);
            margin: 0 auto;
            padding: 3rem 0;
        }

        .card {
            overflow: hidden;
            border: 1px solid #e2e8f0;
            border-radius: 1rem;
            background: #fff;
            box-shadow: 0 10px 30px rgba(15, 23, 42, .08);
        }

        .heading {
            padding: 1.5rem;
            border-bottom: 1px solid #e2e8f0;
        }

        h1 {
            margin: 0;
            font-size: 1.5rem;
        }

        .subtitle {
            margin: .5rem 0 0;
            color: #64748b;
            font-size: .9rem;
        }

        .status {
            display: inline-flex;
            margin-top: 1rem;
            padding: .4rem .75rem;
            border-radius: 999px;
            background: #e0f2fe;
            color: #0369a1;
            font-size: .8rem;
            font-weight: 700;
        }

        dl {
            margin: 0;
            padding: .5rem 1.5rem 1.5rem;
        }

        .row {
            display: grid;
            grid-template-columns: 9rem 1fr;
            gap: 1rem;
            padding: .85rem 0;
            border-bottom: 1px solid #f1f5f9;
        }

        .row:last-child {
            border-bottom: 0;
        }

        dt {
            color: #64748b;
            font-size: .85rem;
        }

        dd {
            margin: 0;
            color: #1e293b;
            font-size: .9rem;
            font-weight: 600;
            overflow-wrap: anywhere;
        }

        .notice {
            margin: 1.5rem;
            padding: .9rem 1rem;
            border-radius: .65rem;
            background: #f8fafc;
            color: #64748b;
            font-size: .8rem;
        }

        @media (max-width: 30rem) {
            .row {
                grid-template-columns: 1fr;
                gap: .25rem;
            }
        }
    </style>
</head>
<body>
    @php
        $clientStatus = app(\App\Services\ClientDocumentStatus::class)->for($document);
        $statusStyle = 'background: color-mix(in srgb, '.$clientStatus['color'].' 14%, white); color: '.$clientStatus['color'];
    @endphp

    <main>
        <section class="card">
            <div class="heading">
                <h1>Document Status</h1>
                <p class="subtitle">For security, this public page only shows the document's general status.</p>
                <span class="status" style="{{ $statusStyle }}">
                    {{ $clientStatus['label'] }}
                </span>
            </div>

            <dl>
                <div class="row">
                    <dt>LAO Number</dt>
                    <dd>{{ $document->lao_number ?: 'Not assigned' }}</dd>
                </div>
            </dl>

            <p class="notice">
                Sign in to your account or contact the Legal Affairs Office if you need assistance.
            </p>
        </section>
    </main>
</body>
</html>
