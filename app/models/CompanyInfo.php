<?php
class CompanyInfo {
    private $connection;

    // Stores the PDO connection used for company information CRUD.
    public function __construct($connection) {
        $this->connection = $connection;
    }

    // Reads the first company information record (Read).
    public function getCompanyInfo() {
        $query = "SELECT companyInfoId, address, phoneNumber, email, logoKey
                  FROM companyInfo
                  ORDER BY companyInfoId
                  LIMIT 1";
        $statement = $this->connection->query($query);

        return $statement->fetch(PDO::FETCH_ASSOC);
    }

    // Updates the company address, phone, email, and logo (Update).
    public function update($companyInfoId, $address, $phoneNumber, $email, $logoKey) {
        $query = "UPDATE companyInfo
                  SET address = :address, phoneNumber = :phoneNumber,
                      email = :email, logoKey = :logoKey
                  WHERE companyInfoId = :companyInfoId";
        $statement = $this->connection->prepare($query);
        $statement->execute([
            ':companyInfoId' => $companyInfoId,
            ':address' => $address,
            ':phoneNumber' => $phoneNumber,
            ':email' => $email,
            ':logoKey' => $logoKey
        ]);
    }
}
