@if ($changeover)
    <section class="changes">
        <h2>{{ implode(' · ', array_filter([
            __('print.changeover_to', ['number' => $changeover['to']->number]),
            $changeover['music'] === [] ? null : __('print.during', ['music' => implode(', ', $changeover['music'])]),
        ])) }}</h2>
        @if ($changeover['changes'] === [])
            <p>{{ __('print.nothing_changes') }}</p>
        @else
            <table>
                <thead>
                    <tr>
                        @foreach (['element', 'was', 'becomes', 'who'] as $column)
                            <th scope="col">{{ __("print.{$column}") }}</th>
                        @endforeach
                    </tr>
                </thead>
                <tbody>
                    @foreach ($changeover['changes'] as $change)
                        <tr>
                            <th scope="row">{{ $change['element'] }}</th>
                            <td>{{ $change['was'] ?? '-' }}</td>
                            <td>{{ $change['becomes'] }}</td>
                            <td>{{ $change['by'] ?? __('print.crew') }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @endif
    </section>
@endif
