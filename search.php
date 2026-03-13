<?php
$conn = new mysqli("localhost","root","","chatmet");
if ($conn->connect_error) {
    echo "Database connection failed";
    exit;
}

$q = trim($_POST['query'] ?? '');
if ($q == '') {
    echo "Please type something 🙂";
    exit;
}

$search = strtolower($conn->real_escape_string($q));

/* ================= SPELLING FIX ================= */
$typoFix = [
    'syllbus'=>'syllabus','sylabus'=>'syllabus',
    'faclty'=>'faculty','techer'=>'faculty',
    'mechnical'=>'mechanical','chemcal'=>'chemical',
    'civel'=>'civil','copmuter'=>'computer',
    'padhati'=>'teaches','padhate'=>'teaches',
    'dikhao'=>'show','batao'=>'tell'
];
foreach ($typoFix as $w=>$r){
    $search = str_replace($w,$r,$search);
}

/* ================= DETECTION ================= */
$isAdmission   = str_contains($search,'admission');
$isReadmission = str_contains($search,'readmission'); // Line 70 fix
$isSeats       = str_contains($search,'seat');
$isFaculty     = str_contains($search,'faculty') || str_contains($search,'teacher') || str_contains($search,'sir') || str_contains($search,'mam');
$isSyllabus    = str_contains($search,'syllabus') || str_contains($search,'pdf');
$isHowMany     = preg_match('/(how many|kitne|total|numbers)/', $search);
$isPrincipal   = str_contains($search,'principal'); // Line 136 fix
$isHOD = str_contains($search,'hod') || str_contains($search,'head');


/* ================= SEMESTER DETECTION ================= */
$semester = '';

if (preg_match('/(1st|first)/', $search)) $semester = '1st';
elseif (preg_match('/(2nd|second)/', $search)) $semester = '2nd';
elseif (preg_match('/(3rd|third)/', $search)) $semester = '3rd';
elseif (preg_match('/(4th|fourth)/', $search)) $semester = '4th';
elseif (preg_match('/(5th|fifth)/', $search)) $semester = '5th';
elseif (preg_match('/(6th|sixth)/', $search)) $semester = '6th';

/* ================= PRINCIPAL LOGIC ================= */
if ($isPrincipal) {
    $sql = "SELECT f.faculty_name, f.qualification, f.experience, b.branch_name 
            FROM faculty f 
            LEFT JOIN branch b ON f.branch_id = b.branch_id 
            WHERE f.position = 'Principal' LIMIT 1";
    $res = $conn->query($sql);
    
    if ($res && $f = $res->fetch_assoc()) {
        echo "<b> College Principal Details</b><br><br>";
        echo "<b>Name:</b> {$f['faculty_name']}<br>";
        echo "<b>Qualification:</b> {$f['qualification']}<br>";
        echo "<b>Experience:</b> {$f['experience']}<br>";
        exit;
    }
}

/* ================= BRANCH DETECTION ================= */
$branch = '';

if (str_contains($search,'information technology') || preg_match('/\bit\b/',$search)) {
    $branch = 'Information Technology';
} 
elseif (str_contains($search,'computer') || str_contains($search,'cse')) {
    $branch = 'Computer Science Engineering';
} 
elseif (str_contains($search,'mechanical')) {
    $branch = 'Mechanical';
} 
elseif (str_contains($search,'chemical')) {
    $branch = 'Chemical';
} 
elseif (str_contains($search,'civil')) {
    $branch = 'Civil';
}

/* ================= HOD LOGIC ================= */
if ($isHOD && $branch != '') {

    $stmt = $conn->prepare("SELECT hod FROM branch WHERE branch_name = ?");
    $stmt->bind_param("s", $branch);
    $stmt->execute();
    $res = $stmt->get_result();

    if ($res && $r = $res->fetch_assoc()) {

        echo "<b>HOD Details</b><br><br>";
        echo "<b>Name:</b> {$r['hod']}<br>";
        echo "<b>Branch:</b> $branch<br>";

        $stmt->close();
        exit;
    }
}

/* ================= BRANCH DETAILS ================= */
if ($branch != '' && !$isHOD && !$isFaculty && !$isSyllabus && !$isAdmission && !$isSeats && !$isReadmission) {
    $res = $conn->query("SELECT * FROM branch WHERE branch_name='$branch'");
    if ($res && $r = $res->fetch_assoc()) {
        echo "<b>--- $branch Details ---</b><br><br>";
        echo "<b>HOD:</b> {$r['hod']}<br>";
        echo "<b>Total Seats:</b> {$r['no_of_seats']}<br>";
        echo "<b>Admission Fees:</b> ₹{$r['admission_fees']}<br>";
        exit;
    }
}



/* ================= FEES ================= */
if ($branch != '' && ($isAdmission || $isReadmission)) {
    $stmt = $conn->prepare("SELECT admission_fees, readmission_fees, sc_st_fees, girls_admission_fees, girls_readmission_fees FROM branch WHERE branch_name = ?");
    $stmt->bind_param("s", $branch);
    $stmt->execute();
    $res = $stmt->get_result();
    if ($res && $r = $res->fetch_assoc()) {
        echo "<b>{$branch} Fee Details</b><br><br>";
        if ($isAdmission) {
            echo "<b>Admission Fees:</b> ₹{$r['admission_fees']}<br>";
            echo "<b>SC/ST Fees:</b> ₹{$r['sc_st_fees']}<br>";
            echo "<b>Girls Admission Fees:</b> ₹{$r['girls_admission_fees']}<br>";
        }
        if ($isReadmission) {
            echo "<b>Readmission Fees:</b> ₹{$r['readmission_fees']}<br>";
            echo "<b>Girls Readmission Fees:</b> ₹{$r['girls_readmission_fees']}<br>";
        }
        $stmt->close();
        exit;
    }
}

/* ================= SEATS ================= */
if ($isSeats && $branch != '') {
    $res = $conn->query("SELECT no_of_seats FROM branch WHERE branch_name='$branch'");
    if ($res && $r = $res->fetch_assoc()) {
        echo "<b>$branch Total Seats:</b> {$r['no_of_seats']}";
        exit;
    }
}

/* ================= SYLLABUS ================= */
if ($isSyllabus && $branch != '') {

    $sql = "SELECT s.semester, s.file_path, b.branch_name 
            FROM syllabus s 
            JOIN branch b ON s.branch_id = b.branch_id 
            WHERE b.branch_name = ?";

    // Agar specific semester hai to filter add karo
    if ($semester != '') {
        $sql .= " AND s.semester = ?";
    }

    $stmt = $conn->prepare($sql);

    if ($semester != '') {
        $stmt->bind_param("ss", $branch, $semester);
    } else {
        $stmt->bind_param("s", $branch);
    }

    $stmt->execute();
    $res = $stmt->get_result();

    if ($res && $res->num_rows > 0) {

        echo "<b>Syllabus Download</b><br><br>";

        while ($r = $res->fetch_assoc()) {
            echo "• {$r['branch_name']} ({$r['semester']}) - 
                  <a href='{$r['file_path']}' target='_blank'>Download PDF</a><br>";
        }

        $stmt->close();
        exit;
    }
}

/* ================= FACULTY BY BRANCH ================= */
if ($isFaculty && $branch != '') {
    $res = $conn->query("SELECT faculty_name, position FROM faculty f JOIN branch b ON f.branch_id=b.branch_id WHERE b.branch_name='$branch'");
    if ($res && $res->num_rows > 0) {
        if ($isHowMany) {
            echo "<b>$branch</b> mein total <b>".$res->num_rows." faculty members</b> hain.";
        } else {
            echo "<b>$branch Faculty List</b><br><br>";
            while($f = $res->fetch_assoc()){
                echo "• {$f['faculty_name']} ({$f['position']})<br>";
            }
        }
        exit;
    }
}

/* ================= FACULTY BY NAME (FINAL FIX) ================= */

$nameQuery = str_replace(
    ['kya','padhati','padhate','hai','sir','mam','ka','show','er','mr','ms'],
    '',
    $search
);

$nameQuery = trim($nameQuery);

if ($nameQuery != '') {

    $words = explode(" ", $nameQuery);

    $conditions = [];
    foreach ($words as $w) {
        if (strlen($w) > 2) {
            $conditions[] = "LOWER(f.faculty_name) LIKE '%$w%'";
        }
    }

    if (!empty($conditions)) {

        // CHANGE: AND → OR
        $whereClause = implode(" OR ", $conditions);

        $sql = "SELECT f.faculty_id, f.faculty_name, f.position, 
                       f.qualification, f.experience, b.branch_name
                FROM faculty f 
                JOIN branch b ON f.branch_id = b.branch_id
                WHERE $whereClause
                LIMIT 1";

        $res = $conn->query($sql);

        if ($res && $res->num_rows > 0) {

            $f = $res->fetch_assoc();

            echo "<div class='faculty-card'>
                  <b>Faculty Details</b><br><br>
                  <b>Name:</b> {$f['faculty_name']}<br>
                  <b>Branch:</b> {$f['branch_name']}<br>
                  <b>Position:</b> {$f['position']}<br>
                  <b>Qualification:</b> {$f['qualification']}<br>
                  <b>Experience:</b> {$f['experience']}<br>";

            $fid = $f['faculty_id'];

            $subSql = "SELECT s.subject_name, s.semester 
                       FROM subject s 
                       JOIN faculty_subject fs ON s.subject_id = fs.subject_id 
                       WHERE fs.faculty_id = '$fid'";

            $sub = $conn->query($subSql);

            if ($sub && $sub->num_rows > 0) {
                echo "<br><b>Subjects:</b><br>";
                while ($s = $sub->fetch_assoc()) {
                    echo "• {$s['subject_name']} ({$s['semester']})<br>";
                }
            }

            echo "</div>";
            exit;
        }
    }
}

/* ================= FALLBACK ================= */
echo "🤖 Maaf kijiye, mujhe iska jawab nahi mila. <br>Aap Principal, Branch, Syllabus ya Fees ke baare mein pooch sakte hain.";

$conn->close();
?>