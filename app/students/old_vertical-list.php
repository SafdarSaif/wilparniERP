<?php
if (isset($_GET['id']) && !empty($_GET['id'])) {
  require '../../includes/db-config.php';
  session_start();

  $role_query = str_replace("{{ table }}", "Users", $_SESSION['RoleQuery']);
  $role_query = str_replace("{{ column }}", "ID", $role_query);

  echo '<option value="">Choose</option>';

  $university_id = (int) $_GET['id']; // from payload id=21

  $Usersquery = '';
  $userArr = array("Academic Head", "Accountant", "Administrator", "Counsellor", "Operations", "Sub-Counsellor", "University Head");

  if ($_SESSION['Role'] == "Center") {
    $Usersquery = " AND (Users.Role ='Center' OR Users.Role ='Sub-Center')";
  } else if (in_array($_SESSION['Role'], $userArr)) {
    $Usersquery = " AND Users.Role ='Center'";
  }

  $centers = $conn->query("
    SELECT Users.ID, CONCAT(Users.Name, ' (', Users.Code, ')') as Name 
    FROM University_User 
    LEFT JOIN Users ON University_User.`User_ID` = Users.ID 
    WHERE University_User.University_ID = $university_id 
      $Usersquery 
      $role_query 
    GROUP BY Users.ID 
    ORDER BY Users.Code ASC
  ");

  while ($center = $centers->fetch_assoc()) { ?>
    <option value="<?php echo $center['ID'] ?>"><?php echo $center['Name'] ?></option>
  <?php }
}
