<?php if (isset($_GET['id'])) {
  session_start();
  require '../../../../includes/db-config.php';


  $id = intval($_GET['id']);

  $searchQuery = '';
  $filterQueryUser = "";
  if (isset($_SESSION['filterByUser'])) {
    $filterQueryUser = $_SESSION['filterByUser'];
  }

  $adm_session = "";
  if (isset($_SESSION['adm_session'])) {
    $adm_session = $_SESSION['adm_session'];
  }
  $user_id = NULL;
  $query = "";
  // if ($_SESSION['Role'] == 'Sub-Center') {
  //   $user_id = getCenterIdFunc($conn, $id);
  //   $query = " AND Students.Added_By =$id AND `User_ID` = $user_id";
  // } else {
  //   $query = " AND `User_ID` = $id";
  // }
// echo $query;die;
  $searchQuery .= $adm_session . $filterQueryUser . $query;

  $studentsArr = [];
 $invoices = $conn->query("SELECT Invoices.ID FROM Invoices LEFT JOIN Payments ON Invoices.Invoice_No = Payments.Transaction_ID AND Payments.Type = 1  LEFT JOIN Students ON Invoices.Student_ID = Students.ID WHERE `User_ID` = $id AND Invoices.University_ID = " . $_SESSION['university_id'] . " AND Payments.Status = 1 $query");
  if ($invoices->num_rows > 0) {
    // echo "SELECT i.ID, p.Transaction_ID,p.Gateway_ID, i.Amount, i.Duration, Students.ID,Students.Added_For, Students.First_Name, Students.Middle_Name, Students.Last_Name, Students.Unique_ID, Students.Duration, i.Student_ID, i.Duration, i.Created_At FROM Students LEFT JOIN Invoices AS i ON Students.ID = i.Student_ID LEFT JOIN Payments AS p  ON i.Invoice_No = p.Transaction_ID  WHERE Students.Step = 4 AND p.Status = 1 AND i.Student_ID IS NOT NULL $searchQuery ORDER BY `i`.`Created_At` DESC ";die;
    $students = $conn->query("SELECT i.ID, p.Transaction_ID,p.Gateway_ID, i.Amount, i.Duration, Students.ID,Students.Added_For, Students.First_Name, Students.Middle_Name, Students.Last_Name, Students.Unique_ID, Students.Duration, i.Student_ID, i.Duration, i.Created_At FROM Students LEFT JOIN Invoices AS i ON Students.ID = i.Student_ID LEFT JOIN Payments AS p  ON i.Invoice_No = p.Transaction_ID  WHERE Students.Step = 4 AND p.Status = 1 AND i.Student_ID IS NOT NULL $searchQuery ORDER BY `i`.`Created_At` DESC ");
    while ($row = $students->fetch_assoc()) {
      $studentsArr[] = $row;
    }
  }

  $wallet_invoices = $conn->query("SELECT  Wallet_Invoices.ID FROM Wallet_Invoices LEFT JOIN Wallet_Payments ON Wallet_Invoices.Invoice_No = Wallet_Payments.Transaction_ID AND Wallet_Payments.Type = 3 LEFT JOIN Students ON Wallet_Invoices.Student_ID = Students.ID WHERE  Wallet_Invoices.University_ID = " . $_SESSION['university_id'] . " AND Wallet_Payments.Status = 1 $query");

  // $wallet_invoices = $conn->query("SELECT Student_ID, Duration FROM Wallet_Invoices LEFT JOIN Wallet_Payments ON Wallet_Invoices.Invoice_No = Wallet_Payments.Transaction_ID AND Wallet_Payments.Type = 3 WHERE `User_ID` = $id AND Wallet_Invoices.University_ID = " . $_SESSION['university_id'] . " AND Wallet_Payments.Status = 1");
  if ($wallet_invoices->num_rows > 0) {

    $wallet_invoices_students = $conn->query("SELECT wi.ID, wp.Transaction_ID,wp.Gateway_ID, wi.Amount, wi.Duration, Students.ID,Students.Added_For, Students.First_Name, Students.Middle_Name, Students.Last_Name, Students.Unique_ID, Students.Duration, wi.Student_ID, wi.Duration, wi.Created_At FROM Students LEFT JOIN Wallet_Invoices AS wi ON Students.ID = wi.Student_ID LEFT JOIN Wallet_Payments AS wp  ON wi.Invoice_No = wp.Transaction_ID  WHERE Students.Step = 4 AND wp.Status = 1 AND wi.Student_ID IS NOT NULL $searchQuery ORDER BY `wi`.`Created_At` DESC ");
    while ($row = $wallet_invoices_students->fetch_assoc()) {
      $studentsArr[] = $row;
    }
  }
  // echo "<pre>"; print_r($studentsArr);die;
  if (count($studentsArr) == 0) { ?>
    <div class="row">
      <div class="col-lg-12 text-center">
        No student(s) found!
      </div>
    </div>
  <?php } else {
    ?>
    <div class="row">
      <div class="col-lg-12">
        <div class="table-bordered px-3 py-2">
          <table class="table table-hover table-responsive " style="margin-top:0px !important;">
            <thead>
              <tr>
                <th style="width:10% !important;">Processed On</th>
                <th style="width:10% !important;">Particular</th>
                <th style="width:10% !important;">Transaction ID</th>
                <th style="width:10% !important;">Student ID</th>
                <th style="width:20% !important;">Student Name</th>
                <th style="width:10% !important;">Duration</th>
                <th style="width:10% !important;">Added By</th>
                <th style="width:10% !important;">Paid</th>
                <!-- <th></th> -->
              </tr>
            </thead>
            <tbody>
              <?php

              //  while ($student = $students->fetch_assoc()) {
              foreach ($studentsArr as $student) {

                $student_name = array_filter(array($student['First_Name'], $student['Middle_Name'], $student['Last_Name'])) ?>
                <tr>
                  <td><?= date("d-m-Y", strtotime($student['Created_At'])) ?></td>
                  <td><?= $student['Gateway_ID'] ?></td>
                  <td><?= $student['Transaction_ID'] ?></td>
                  <td><b><?php echo !empty($student['Unique_ID']) ? $student['Unique_ID'] : sprintf("%'.06d\n", $student['ID']) ?></b></td>
                  <td><?= implode(" ", $student_name) ?></td>
                  <td><?= $student['Duration'] ?></td>
                  <td><?= getAddedBy($conn, $student['Added_For']) ?></td>
                  <td><?= "&#8377; " . abs($student['Amount']); ?></td>
                  <!-- <td>
                    <center><span class="cursor-pointer text-danger font-weight-bold"
                        onclick="cancelStudent('<?= $student['ID'] ?>', '<?= $id ?>')">Cancel</span></center>
                  </td> -->
                </tr>
              <?php } ?>
            </tbody>
          </table>
        </div>
      </div>
    </div>
  <?php } ?>

  <script>
    function cancelStudent(id, center) {
      $.ajax({
        url: '/app/centers/ledgers/cancel/create?id=' + id + '&center=' + center,
        type: 'GET',
        success: function (data) {
          $('#md-modal-content').html(data);
          $("#mdmodal").modal('show');
        }
      })
    }
  </script>

<?php } ?>