<div class="activity-log-table-wrap">
  <table class="activity-log-table">
    <thead>
      <tr>
        <th scope="col">Waktu</th>
        <th scope="col">Aktor</th>
        <th scope="col">Aktivitas</th>
        <th scope="col">Keterangan</th>
      </tr>
    </thead>
    <tbody>
      @forelse ($activityLogs as $log)
        <tr>
          <td class="activity-log-time">{{ $log->occurred_at->translatedFormat('d M Y H:i') }}</td>
          <td>
            <strong>{{ $log->actor_name }}</strong>
            <span class="activity-log-role">{{ $log->actor_role === 'admin' ? 'Admin' : 'Operator OPD' }}</span>
          </td>
          <td><span class="activity-log-action">{{ $log->activity }}</span></td>
          <td>
            <div class="activity-log-details">{{ $log->details }}</div>
            @if ($showOrganization && $log->organization)
              <span class="activity-log-organization">{{ $log->organization->name }}</span>
            @endif
          </td>
        </tr>
      @empty
        <tr>
          <td class="activity-log-empty" colspan="4">{{ $emptyMessage }}</td>
        </tr>
      @endforelse
    </tbody>
  </table>
</div>
<div class="activity-log-pagination">{{ $activityLogs->links() }}</div>
