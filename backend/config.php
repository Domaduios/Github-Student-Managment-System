<?php
$isProd = (bool)(getenv('VERCEL') || getenv('DATABASE_URL'));
ini_set('display_errors', ($isProd && getenv('APP_DEBUG') !== '1') ? '0' : '1');
error_reporting(E_ALL);

require_once __DIR__ . '/session_compat.php';
require_once __DIR__ . '/db_compat.php';

define('DB_HOST', getenv('DB_HOST') ?: 'localhost');
define('DB_USER', getenv('DB_USER') ?: 'root');
define('DB_PASS', getenv('DB_PASS') ?: '');
define('DB_NAME', getenv('DB_NAME') ?: 'student_management');

define('APP_NAME', 'Student Management System');
define('APP_URL', getenv('APP_URL') ?: 'https://student-management-system-demo.vercel.app');

$clientIP = $_SERVER['REMOTE_ADDR'] ?? 'Unknown';
$protocol = $_SERVER['SERVER_PROTOCOL'] ?? 'HTTP/1.1';
$serverPort = $_SERVER['SERVER_PORT'] ?? 80;

$smsColMap = [
    'userid' => 'UserID', 'username' => 'Username', 'password' => 'Password',
    'role' => 'Role', 'email' => 'Email', 'ipaddress' => 'IPAddress',
    'registrationdate' => 'RegistrationDate', 'studentid' => 'StudentID',
    'name' => 'Name', 'phone' => 'Phone', 'department' => 'Department',
    'year' => 'Year', 'dateofbirth' => 'DateOfBirth', 'address' => 'Address',
    'enrollmentdate' => 'EnrollmentDate', 'courseid' => 'CourseID',
    'coursecode' => 'CourseCode', 'coursename' => 'CourseName',
    'credits' => 'Credits', 'instructorname' => 'InstructorName',
    'semester' => 'Semester', 'enrollmentid' => 'EnrollmentID',
    'status' => 'Status', 'gradeid' => 'GradeID', 'midterm' => 'Midterm',
    'final' => 'Final', 'assignments' => 'Assignments', 'total' => 'Total',
    'lettergrade' => 'LetterGrade', 'gpa' => 'GPA', 'attendanceid' => 'AttendanceID',
    'date' => 'Date', 'logid' => 'LogID', 'userrole' => 'UserRole',
    'action' => 'Action', 'category' => 'Category', 'targettype' => 'TargetType',
    'targetid' => 'TargetID', 'useragent' => 'UserAgent', 'method' => 'Method',
    'statuscode' => 'StatusCode', 'details' => 'Details', 'createdat' => 'CreatedAt',
    'studentname' => 'StudentName', 'enrolledstudents' => 'EnrolledStudents',
    'averagegpa' => 'AverageGPA', 'totalclasses' => 'TotalClasses',
    'presentcount' => 'PresentCount', 'absentcount' => 'AbsentCount',
    'latecount' => 'LateCount', 'attendancepercentage' => 'AttendancePercentage',
    'avg_gpa' => 'avg_gpa', 'count' => 'count', 'c' => 'c',
    'label' => 'label', 'hour' => 'hour',
];

try {
    $dbUrl = getenv('DATABASE_URL');
    if ($dbUrl) {
        [$dsn, $user, $pass] = explode('|', $dbUrl, 3);
        $conn = new PgMysqliCompat($dsn, $user, $pass, 'sms', $smsColMap);
    } else {
        $conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);
        if ($conn->connect_error) {
            throw new Exception("Database Connection Failed: " . $conn->connect_error);
        }
        $conn->set_charset("utf8mb4");
    }
} catch (Throwable $e) {
    error_log($e->getMessage());
    http_response_code(500);
    die('Database connection unavailable. Please try again later.');
}
