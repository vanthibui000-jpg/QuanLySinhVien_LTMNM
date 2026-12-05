@include('timetable.week', [
    'calendarRoute' => 'lecturer.schedule',
    'weekFilters' => array_filter(['semester_id' => $semesterId]),
    'emptyMessage' => 'Không có lịch dạy trong tuần này.',
])
