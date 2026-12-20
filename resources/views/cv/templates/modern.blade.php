<!DOCTYPE html>
<html lang="{{ $lang }}">
<head>
    <meta charset="UTF-8">
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: 'DejaVu Sans', sans-serif; font-size: 10pt; color: #1f2937; line-height: 1.5; }

        .header { background: linear-gradient(135deg, #4f46e5, #7c3aed); color: white; padding: 30px; display: flex; align-items: center; gap: 20px; }
        .avatar { width: 80px; height: 80px; border-radius: 50%; border: 3px solid rgba(255,255,255,0.5); object-fit: cover; }
        .header-info h1 { font-size: 22pt; font-weight: 700; margin-bottom: 4px; }
        .header-info .headline { font-size: 11pt; opacity: 0.9; }
        .header-info .contact { font-size: 9pt; opacity: 0.8; margin-top: 6px; }

        .body { display: flex; min-height: 600px; }
        .sidebar { width: 33%; background: #f8fafc; padding: 20px; border-right: 1px solid #e5e7eb; }
        .main { width: 67%; padding: 20px; }

        .section { margin-bottom: 20px; }
        .section-title { font-size: 10pt; font-weight: 700; color: #4f46e5; text-transform: uppercase; letter-spacing: 1px; border-bottom: 2px solid #4f46e5; padding-bottom: 4px; margin-bottom: 12px; }

        .skill-item { display: flex; justify-content: space-between; align-items: center; margin-bottom: 6px; font-size: 9pt; }
        .skill-bar { height: 5px; background: #e5e7eb; border-radius: 99px; flex: 1; margin: 0 8px; }
        .skill-fill { height: 100%; background: #4f46e5; border-radius: 99px; }

        .exp-item { margin-bottom: 14px; padding-left: 12px; border-left: 2px solid #e5e7eb; }
        .exp-title { font-weight: 700; font-size: 10pt; }
        .exp-company { color: #4f46e5; font-size: 9pt; }
        .exp-date { color: #6b7280; font-size: 8pt; }
        .exp-desc { font-size: 9pt; color: #374151; margin-top: 4px; }

        .edu-item { margin-bottom: 10px; }
        .edu-school { font-weight: 700; font-size: 9pt; }
        .edu-degree { font-size: 9pt; color: #4f46e5; }
        .edu-year { font-size: 8pt; color: #6b7280; }

        .lang-item { display: flex; justify-content: space-between; font-size: 9pt; margin-bottom: 4px; }
        .lang-level { background: #e0e7ff; color: #4f46e5; padding: 1px 6px; border-radius: 99px; font-size: 8pt; }

        .cert-item { font-size: 9pt; margin-bottom: 6px; }
        .cert-name { font-weight: 600; }
        .cert-issuer { color: #6b7280; }
    </style>
</head>
<body>
    <!-- En-tête -->
    <div class="header">
        @php
            $photo = \App\Support\PrivateFile::dataUri($candidate->photo);
        @endphp
        @if($photo)
            <img src="{{ $photo }}" class="avatar" alt="">
        @endif
        <div class="header-info">
            <h1>{{ $user->full_name }}</h1>
            @if($candidate->headline)
                <div class="headline">{{ $candidate->headline }}</div>
            @endif
            <div class="contact">
                @if($user->email) 📧 {{ $user->email }} @endif
                @if($candidate->phone) &nbsp;|&nbsp; 📱 {{ $candidate->phone }} @endif
                @if($candidate->city) &nbsp;|&nbsp; 📍 {{ $candidate->city }}, {{ $candidate->country }} @endif
                @if($candidate->linkedin_url) &nbsp;|&nbsp; LinkedIn: {{ $candidate->linkedin_url }} @endif
            </div>
        </div>
    </div>

    <div class="body">
        <!-- Sidebar -->
        <div class="sidebar">
            <!-- Compétences -->
            @if($skills->count())
            <div class="section">
                <div class="section-title">Compétences</div>
                @foreach($skills->take(10) as $skill)
                    @php
                        $fill = match($skill->pivot->level) {
                            'beginner' => 25, 'intermediate' => 50,
                            'advanced' => 75, 'expert' => 100, default => 60
                        };
                    @endphp
                    <div class="skill-item">
                        <span>{{ $skill->name }}</span>
                        <div class="skill-bar"><div class="skill-fill" style="width: {{ $fill }}%"></div></div>
                    </div>
                @endforeach
            </div>
            @endif

            <!-- Langues -->
            @if($languages->count())
            <div class="section">
                <div class="section-title">Langues</div>
                @foreach($languages as $lang)
                    <div class="lang-item">
                        <span>{{ $lang->name }}</span>
                        <span class="lang-level">{{ strtoupper($lang->level) }}</span>
                    </div>
                @endforeach
            </div>
            @endif

            <!-- Certifications -->
            @if($certifications->count())
            <div class="section">
                <div class="section-title">Formations et certifications</div>
                @foreach($certifications as $cert)
                    <div class="cert-item">
                        <div class="cert-name">{{ $cert->name }}</div>
                        @if($cert->issuer)<div class="cert-issuer">{{ $cert->issuer }}@if($cert->issued_at) ({{ $cert->issued_at->format('Y') }})@endif</div>@endif
                    </div>
                @endforeach
            </div>
            @endif
        </div>

        <!-- Contenu principal -->
        <div class="main">
            <!-- Résumé -->
            @if($candidate->summary)
            <div class="section">
                <div class="section-title">Profil</div>
                <p style="font-size: 9pt; color: #374151;">{{ $candidate->summary }}</p>
            </div>
            @endif

            <!-- Expériences -->
            @if($experiences->count())
            <div class="section">
                <div class="section-title">Expériences professionnelles</div>
                @foreach($experiences as $exp)
                    <div class="exp-item">
                        <div class="exp-title">{{ $exp->position }}</div>
                        <div class="exp-company">{{ $exp->company_name }}</div>
                        <div class="exp-date">
                            {{ $exp->start_date->format('m/Y') }} —
                            {{ $exp->current ? 'Présent' : $exp->end_date->format('m/Y') }}
                            @if($exp->location) | {{ $exp->location }}@endif
                        </div>
                        @if($exp->description)
                            <div class="exp-desc">{{ $exp->description }}</div>
                        @endif
                    </div>
                @endforeach
            </div>
            @endif

            <!-- Formations -->
            @if($educations->count())
            <div class="section">
                <div class="section-title">Formation</div>
                @foreach($educations as $edu)
                    <div class="edu-item">
                        <div class="edu-school">{{ $edu->school }}</div>
                        @if($edu->degree)<div class="edu-degree">{{ $edu->degree }}@if($edu->field_of_study) – {{ $edu->field_of_study }}@endif</div>@endif
                        <div class="edu-year">{{ $edu->start_year }} — {{ $edu->current ? 'Présent' : ($edu->end_year ?? 'N/A') }}</div>
                    </div>
                @endforeach
            </div>
            @endif
        </div>
    </div>
</body>
</html>
