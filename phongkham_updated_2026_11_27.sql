-- MySQL dump 10.13  Distrib 8.4.3, for Win64 (x86_64)
--
-- Host: localhost    Database: phongkham
-- ------------------------------------------------------
-- Server version	8.4.3

/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!50503 SET NAMES utf8mb4 */;
/*!40103 SET @OLD_TIME_ZONE=@@TIME_ZONE */;
/*!40103 SET TIME_ZONE='+00:00' */;
/*!40014 SET @OLD_UNIQUE_CHECKS=@@UNIQUE_CHECKS, UNIQUE_CHECKS=0 */;
/*!40014 SET @OLD_FOREIGN_KEY_CHECKS=@@FOREIGN_KEY_CHECKS, FOREIGN_KEY_CHECKS=0 */;
/*!40101 SET @OLD_SQL_MODE=@@SQL_MODE, SQL_MODE='NO_AUTO_VALUE_ON_ZERO' */;
/*!40111 SET @OLD_SQL_NOTES=@@SQL_NOTES, SQL_NOTES=0 */;

--
-- Table structure for table `audit_log`
--

DROP TABLE IF EXISTS `audit_log`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `audit_log` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `ma_tai_khoan` int DEFAULT NULL,
  `vai_tro` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `hanh_dong` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `bang_du_lieu` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `ban_ghi_id` varchar(64) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `du_lieu_cu` json DEFAULT NULL,
  `du_lieu_moi` json DEFAULT NULL,
  `ip_address` varchar(45) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `user_agent` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `audit_log_ma_tai_khoan_index` (`ma_tai_khoan`),
  KEY `audit_log_hanh_dong_index` (`hanh_dong`),
  KEY `audit_log_bang_du_lieu_index` (`bang_du_lieu`),
  KEY `audit_log_ban_ghi_id_index` (`ban_ghi_id`)
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `audit_log`
--

LOCK TABLES `audit_log` WRITE;
/*!40000 ALTER TABLE `audit_log` DISABLE KEYS */;
INSERT INTO `audit_log` VALUES (1,1,'admin','update_status','taikhoan','14',NULL,'{\"MaBenhNhan\": \"3\", \"trangthaihoatdong\": \"active\"}','127.0.0.1','Mozilla/5.0 (Windows NT; Windows NT 10.0; en-US) WindowsPowerShell/5.1.22621.4249','2026-11-26 22:29:29');
/*!40000 ALTER TABLE `audit_log` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `bacsi`
--

DROP TABLE IF EXISTS `bacsi`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `bacsi` (
  `MaBacSi` int NOT NULL AUTO_INCREMENT,
  `MaTaiKhoan` int DEFAULT NULL,
  `ho` varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_vietnamese_ci NOT NULL,
  `ten` varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_vietnamese_ci NOT NULL,
  `ngaysinh` date DEFAULT NULL,
  `gioitinh` varchar(10) CHARACTER SET utf8mb4 COLLATE utf8mb4_vietnamese_ci DEFAULT NULL,
  `ChuyenKhoa` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_vietnamese_ci DEFAULT NULL,
  `MaKhoa` int DEFAULT NULL,
  `BangCap` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_vietnamese_ci DEFAULT NULL,
  `KinhNghiem` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_vietnamese_ci DEFAULT NULL,
  PRIMARY KEY (`MaBacSi`),
  KEY `fk_bacsi_taikhoan` (`MaTaiKhoan`),
  KEY `bacsi_makhoa_idx` (`MaKhoa`),
  CONSTRAINT `fk_bacsi_taikhoan` FOREIGN KEY (`MaTaiKhoan`) REFERENCES `taikhoan` (`MaTaiKhoan`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=6 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_vietnamese_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `bacsi`
--

LOCK TABLES `bacsi` WRITE;
/*!40000 ALTER TABLE `bacsi` DISABLE KEYS */;
INSERT INTO `bacsi` VALUES (3,10,'Kiều','Vi','2005-11-15','Nữ','Khoa Khám bệnh',1,'Thạc sĩ','1 năm'),(4,11,'Thế','Vinh','2004-10-24','Nam','Khoa Khám bệnh',1,'Bác sĩ','0 năm'),(5,13,'Hoàng','Vy','2004-11-20','Nam','Khoa Xét nghiệm',10,'Tiến sĩ','1 năm');
/*!40000 ALTER TABLE `bacsi` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `benh`
--

DROP TABLE IF EXISTS `benh`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `benh` (
  `MaBenh` int NOT NULL AUTO_INCREMENT,
  `TenBenh` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_vietnamese_ci NOT NULL,
  `MoTa` text CHARACTER SET utf8mb4 COLLATE utf8mb4_vietnamese_ci,
  `mabenhly` varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_vietnamese_ci NOT NULL,
  PRIMARY KEY (`MaBenh`)
) ENGINE=InnoDB AUTO_INCREMENT=16 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_vietnamese_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `benh`
--

LOCK TABLES `benh` WRITE;
/*!40000 ALTER TABLE `benh` DISABLE KEYS */;
INSERT INTO `benh` VALUES (1,'Cảm lạnh thông thường','Người bệnh thường nghẹt mũi, chảy mũi, hắt hơi, đau họng nhẹ, ho ít, có thể sốt nhẹ. Thường tự khỏi sau vài ngày, hay gặp khi thay đổi thời tiết hoặc tiếp xúc người đang bệnh.','J00'),(2,'Viêm phế quản cấp','Viêm nhiễm niêm mạc ống phế quản.','J20'),(3,'Sốt xuất huyết Dengue','Bệnh truyền nhiễm do virus Dengue.','A90'),(4,'Tăng huyết áp vô căn','Huyết áp cao không rõ nguyên nhân.','I10'),(5,'Đái tháo đường tuýp 2','Rối loạn chuyển hóa đường.','E11'),(6,'Viêm dạ dày cấp','Viêm niêm mạc dạ dày.','K29'),(7,'Sỏi thận','Sự lắng đọng chất khoáng trong thận.','N20'),(8,'Viêm đa khớp dạng thấp','Bệnh tự miễn gây viêm các khớp.','M05'),(9,'Rối loạn lo âu lan tỏa','Trạng thái lo âu kéo dài không rõ nguyên nhân.','F41'),(10,'Viêm tai giữa cấp','Nhiễm trùng tai giữa, thường gặp ở trẻ em.','H66'),(11,'Bệnh phổi tắc nghẽn mạn tính (COPD)','Hội chứng tắc nghẽn đường thở.','J44'),(12,'Viêm Gan B mạn tính','Nhiễm virus viêm gan B kéo dài trên 6 tháng.','B18.1'),(13,'Thoát vị đĩa đệm cột sống cổ','Đĩa đệm chệch khỏi vị trí gây chèn ép dây thần kinh.','M50'),(14,'Hội chứng ống cổ tay','Chèn ép dây thần kinh giữa tại cổ tay.','G56.0'),(15,'Gout','Viêm khớp do lắng đọng tinh thể acid uric.','M10');
/*!40000 ALTER TABLE `benh` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `benhnhan`
--

DROP TABLE IF EXISTS `benhnhan`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `benhnhan` (
  `MaBenhNhan` int NOT NULL AUTO_INCREMENT,
  `MaTaiKhoan` int DEFAULT NULL,
  `ho` varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_vietnamese_ci NOT NULL,
  `ten` varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_vietnamese_ci NOT NULL,
  `ngaysinh` date DEFAULT NULL,
  `gioitinh` varchar(10) CHARACTER SET utf8mb4 COLLATE utf8mb4_vietnamese_ci DEFAULT NULL,
  `cccd` varchar(20) CHARACTER SET utf8mb4 COLLATE utf8mb4_vietnamese_ci DEFAULT NULL,
  `sdt_lien_he` varchar(15) COLLATE utf8mb4_vietnamese_ci DEFAULT NULL,
  `diachi` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_vietnamese_ci DEFAULT NULL,
  `BHYT` varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_vietnamese_ci DEFAULT NULL,
  `deleted_at` timestamp NULL DEFAULT NULL,
  `la_benh_nhan_chua_ro` tinyint(1) NOT NULL DEFAULT '0',
  PRIMARY KEY (`MaBenhNhan`),
  KEY `fk_benhnhan_taikhoan` (`MaTaiKhoan`),
  KEY `benhnhan_deleted_at_index` (`deleted_at`),
  KEY `benhnhan_cccd_idx` (`cccd`),
  CONSTRAINT `fk_benhnhan_taikhoan` FOREIGN KEY (`MaTaiKhoan`) REFERENCES `taikhoan` (`MaTaiKhoan`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=4 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_vietnamese_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `benhnhan`
--

LOCK TABLES `benhnhan` WRITE;
/*!40000 ALTER TABLE `benhnhan` DISABLE KEYS */;
INSERT INTO `benhnhan` VALUES (1,7,'Thế','Long','2004-11-24','Nam','012345678',NULL,'Bình Dương','012345678',NULL,0),(2,12,'Thế','Vinh','2004-11-24','Nam','12345',NULL,'phú yên','12345',NULL,0),(3,14,'Phạm','Đức','2000-01-22','Nam','12345',NULL,'Bình dương','12345',NULL,0);
/*!40000 ALTER TABLE `benhnhan` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `bhyt`
--

DROP TABLE IF EXISTS `bhyt`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `bhyt` (
  `MaBHYT` int NOT NULL AUTO_INCREMENT,
  `MaBenhNhan` int NOT NULL,
  `SoTheBHYT` varchar(20) CHARACTER SET utf8mb4 COLLATE utf8mb4_vietnamese_ci NOT NULL,
  `HoTenTrenThe` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_vietnamese_ci DEFAULT NULL,
  `NgaySinhTrenThe` date DEFAULT NULL,
  `DiaChiDangKy` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_vietnamese_ci DEFAULT NULL,
  `NoiDangKyKCB` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_vietnamese_ci DEFAULT NULL,
  `NgayBatDau` date DEFAULT NULL,
  `NgayHetHan` date DEFAULT NULL,
  `MucHuong` int DEFAULT NULL,
  `TrangThai` varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_vietnamese_ci DEFAULT NULL,
  `NguonDuLieu` varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_vietnamese_ci DEFAULT NULL,
  PRIMARY KEY (`MaBHYT`),
  KEY `FK_BHYT_benhnhan` (`MaBenhNhan`),
  CONSTRAINT `FK_BHYT_benhnhan` FOREIGN KEY (`MaBenhNhan`) REFERENCES `benhnhan` (`MaBenhNhan`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_vietnamese_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `bhyt`
--

LOCK TABLES `bhyt` WRITE;
/*!40000 ALTER TABLE `bhyt` DISABLE KEYS */;
/*!40000 ALTER TABLE `bhyt` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `cai_dat_thong_bao`
--

DROP TABLE IF EXISTS `cai_dat_thong_bao`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `cai_dat_thong_bao` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `ma_tai_khoan` int NOT NULL,
  `loai` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL,
  `bat` tinyint(1) NOT NULL DEFAULT '1',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `cai_dat_thong_bao_ma_tai_khoan_loai_unique` (`ma_tai_khoan`,`loai`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `cai_dat_thong_bao`
--

LOCK TABLES `cai_dat_thong_bao` WRITE;
/*!40000 ALTER TABLE `cai_dat_thong_bao` DISABLE KEYS */;
/*!40000 ALTER TABLE `cai_dat_thong_bao` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `cakham`
--

DROP TABLE IF EXISTS `cakham`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `cakham` (
  `MaCa` int NOT NULL AUTO_INCREMENT,
  `TenCa` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_vietnamese_ci DEFAULT NULL,
  `SoLuongToiDa` int DEFAULT NULL,
  `ThoiLuongKham` int DEFAULT NULL,
  `GioBatDau` time DEFAULT NULL,
  `GioKetThuc` time DEFAULT NULL,
  `TrangThai` varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_vietnamese_ci DEFAULT NULL,
  PRIMARY KEY (`MaCa`)
) ENGINE=InnoDB AUTO_INCREMENT=6 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_vietnamese_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `cakham`
--

LOCK TABLES `cakham` WRITE;
/*!40000 ALTER TABLE `cakham` DISABLE KEYS */;
INSERT INTO `cakham` VALUES (2,'Ca Chiều',20,15,'13:00:00','17:30:00','active'),(3,'Ca Tối',15,15,'18:00:00','21:00:00','active'),(4,'Ca Đêm',10,20,'21:00:00','23:59:00','inactive'),(5,'ca sáng',30,15,'07:00:00','11:00:00','active');
/*!40000 ALTER TABLE `cakham` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `chinh_sach_dat_lich`
--

DROP TABLE IF EXISTS `chinh_sach_dat_lich`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `chinh_sach_dat_lich` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `pham_vi` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'toan_vien',
  `pham_vi_id` int DEFAULT NULL,
  `yeu_cau_coc` tinyint(1) NOT NULL DEFAULT '0',
  `so_tien_coc` decimal(18,2) NOT NULL DEFAULT '0.00',
  `hoan_coc_truoc_gio` int NOT NULL DEFAULT '24',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `chinh_sach_dat_lich_pham_vi_pham_vi_id_unique` (`pham_vi`,`pham_vi_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `chinh_sach_dat_lich`
--

LOCK TABLES `chinh_sach_dat_lich` WRITE;
/*!40000 ALTER TABLE `chinh_sach_dat_lich` DISABLE KEYS */;
/*!40000 ALTER TABLE `chinh_sach_dat_lich` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `chitietlichkham`
--

DROP TABLE IF EXISTS `chitietlichkham`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `chitietlichkham` (
  `MaChiTiet` int NOT NULL AUTO_INCREMENT,
  `MaLichKham` int NOT NULL,
  `MaDichVu` int NOT NULL,
  `SoLuong` int NOT NULL DEFAULT '1',
  `DonGia` decimal(18,2) DEFAULT NULL,
  `ThanhTien` decimal(18,2) DEFAULT NULL,
  `MOTA` varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_vietnamese_ci DEFAULT NULL,
  `TRANGTHAIDUYET` varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_vietnamese_ci DEFAULT NULL,
  PRIMARY KEY (`MaChiTiet`),
  KEY `MaDichVu` (`MaDichVu`),
  CONSTRAINT `chitietlichkham_ibfk_1` FOREIGN KEY (`MaDichVu`) REFERENCES `dichvu` (`MaDichVu`) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=15 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_vietnamese_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `chitietlichkham`
--

LOCK TABLES `chitietlichkham` WRITE;
/*!40000 ALTER TABLE `chitietlichkham` DISABLE KEYS */;
INSERT INTO `chitietlichkham` VALUES (1,1,1,1,150000.00,150000.00,'Cần cập nhật thông tin',NULL),(2,2,1,1,150000.00,150000.00,NULL,'confirmed'),(3,3,1,1,150000.00,150000.00,'Cần cập nhật thông tin','rejected'),(4,4,1,1,150000.00,150000.00,NULL,NULL),(5,5,1,1,150000.00,150000.00,NULL,NULL),(6,6,1,1,150000.00,150000.00,NULL,'confirmed'),(7,7,1,1,150000.00,150000.00,NULL,'confirmed'),(8,8,1,1,150000.00,150000.00,NULL,'confirmed'),(9,9,1,1,150000.00,150000.00,NULL,'confirmed'),(10,10,1,1,150000.00,150000.00,NULL,'confirmed'),(11,11,1,1,150000.00,150000.00,NULL,'confirmed'),(12,12,1,1,150000.00,150000.00,NULL,'confirmed'),(13,13,1,1,150000.00,150000.00,NULL,'confirmed'),(14,14,1,1,150000.00,150000.00,NULL,'confirmed');
/*!40000 ALTER TABLE `chitietlichkham` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `chitietphieuchidinh`
--

DROP TABLE IF EXISTS `chitietphieuchidinh`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `chitietphieuchidinh` (
  `MaChiTietPhieu` int NOT NULL AUTO_INCREMENT,
  `MaPhieu` int NOT NULL,
  `MaDichVu` int NOT NULL,
  `TrangThai` varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_vietnamese_ci DEFAULT NULL,
  `KetQua` text CHARACTER SET utf8mb4 COLLATE utf8mb4_vietnamese_ci,
  `ChiSo` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_vietnamese_ci DEFAULT NULL,
  `FileKetQua` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_vietnamese_ci DEFAULT NULL,
  `NgayCoKetQua` datetime DEFAULT NULL,
  `la_gia_tri_nguy_hiem` tinyint(1) NOT NULL DEFAULT '0',
  `danh_gia` varchar(20) COLLATE utf8mb4_vietnamese_ci DEFAULT NULL,
  `mo_ta_cdha` text COLLATE utf8mb4_vietnamese_ci,
  `nhan_xet_bs_cdha` text COLLATE utf8mb4_vietnamese_ci,
  `de_nghi_bs_cdha` text COLLATE utf8mb4_vietnamese_ci,
  `xac_nhan_boi` int DEFAULT NULL,
  `trang_thai_ket_qua` varchar(20) COLLATE utf8mb4_vietnamese_ci NOT NULL DEFAULT 'nhap',
  PRIMARY KEY (`MaChiTietPhieu`),
  KEY `FK_CTPhieu_Phieu` (`MaPhieu`),
  KEY `MaDichVu` (`MaDichVu`),
  KEY `chitietphieuchidinh_trang_thai_ket_qua_index` (`trang_thai_ket_qua`),
  CONSTRAINT `chitietphieuchidinh_ibfk_1` FOREIGN KEY (`MaDichVu`) REFERENCES `dichvu` (`MaDichVu`) ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT `FK_CTPhieu_Phieu` FOREIGN KEY (`MaPhieu`) REFERENCES `phieuchidinh` (`MaPhieu`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=11 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_vietnamese_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `chitietphieuchidinh`
--

LOCK TABLES `chitietphieuchidinh` WRITE;
/*!40000 ALTER TABLE `chitietphieuchidinh` DISABLE KEYS */;
INSERT INTO `chitietphieuchidinh` VALUES (3,2,2,'completed','ổn','bình thường',NULL,'2026-05-22 10:17:39',0,NULL,NULL,NULL,NULL,NULL,'nhap'),(4,3,2,'completed','Chỉ số bình thường không đáng quan ngại','120mg',NULL,'2026-05-22 10:10:33',0,NULL,NULL,NULL,NULL,NULL,'nhap'),(5,4,15,'processing',NULL,NULL,NULL,NULL,0,NULL,NULL,NULL,NULL,NULL,'nhap'),(6,5,2,'completed','bình thường','ổn',NULL,'2026-05-22 10:16:57',0,NULL,NULL,NULL,NULL,NULL,'nhap'),(7,6,3,'completed','Bình thường','120mg',NULL,'2026-05-22 10:30:12',0,NULL,NULL,NULL,NULL,NULL,'nhap'),(8,7,4,'pending',NULL,NULL,NULL,NULL,0,NULL,NULL,NULL,NULL,NULL,'nhap'),(9,8,2,'completed','kết quả cho ra tất cả đều bình thường','120mg',NULL,'2026-05-22 13:15:03',0,NULL,NULL,NULL,NULL,NULL,'nhap'),(10,9,2,'completed','bình thường','120mg',NULL,'2026-05-24 02:12:43',0,NULL,NULL,NULL,NULL,NULL,'nhap');
/*!40000 ALTER TABLE `chitietphieuchidinh` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `ct_donthuoc`
--

DROP TABLE IF EXISTS `ct_donthuoc`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `ct_donthuoc` (
  `MaChiTiet` int NOT NULL AUTO_INCREMENT,
  `MaDonThuoc` int NOT NULL,
  `MaThuoc` int NOT NULL,
  `LieuDung` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_vietnamese_ci DEFAULT NULL,
  `SoLuong` int NOT NULL,
  `duong_dung` varchar(100) COLLATE utf8mb4_vietnamese_ci DEFAULT NULL,
  `so_ngay_dung` smallint DEFAULT NULL,
  `huong_dan` varchar(255) COLLATE utf8mb4_vietnamese_ci DEFAULT NULL,
  PRIMARY KEY (`MaChiTiet`),
  KEY `FK_CTDonThuoc_DonThuoc` (`MaDonThuoc`),
  KEY `FK_CTDonThuoc_Thuoc` (`MaThuoc`),
  CONSTRAINT `FK_CTDonThuoc_DonThuoc` FOREIGN KEY (`MaDonThuoc`) REFERENCES `donthuoc` (`MaDonThuoc`) ON DELETE CASCADE,
  CONSTRAINT `FK_CTDonThuoc_Thuoc` FOREIGN KEY (`MaThuoc`) REFERENCES `thuoc` (`MaThuoc`)
) ENGINE=InnoDB AUTO_INCREMENT=13 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_vietnamese_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `ct_donthuoc`
--

LOCK TABLES `ct_donthuoc` WRITE;
/*!40000 ALTER TABLE `ct_donthuoc` DISABLE KEYS */;
INSERT INTO `ct_donthuoc` VALUES (1,1,1,'sáng 1v chiều 1v',2,NULL,NULL,NULL),(2,2,1,'ngày uống 2v',8,NULL,NULL,NULL),(3,3,1,'2 lần 1 ngày',10,NULL,NULL,NULL),(4,3,5,'1 ngày 1 v',5,NULL,NULL,NULL),(5,4,1,'2 ngày',2,NULL,NULL,NULL),(6,4,5,'2 ngày',2,NULL,NULL,NULL),(7,4,6,'2 ngày',2,NULL,NULL,NULL),(9,6,5,'2 viên',1,NULL,NULL,NULL),(10,6,6,'2 viên',1,NULL,NULL,NULL),(11,7,9,'2 v',1,NULL,NULL,NULL),(12,8,1,'2v 1 ngày',1,NULL,NULL,NULL);
/*!40000 ALTER TABLE `ct_donthuoc` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `ct_hoadon`
--

DROP TABLE IF EXISTS `ct_hoadon`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `ct_hoadon` (
  `MaChiTiet` int NOT NULL AUTO_INCREMENT,
  `MaHoaDon` int NOT NULL,
  `Loai` varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_vietnamese_ci DEFAULT NULL,
  `MaThamChieu` int DEFAULT NULL,
  `TenHienThi` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_vietnamese_ci DEFAULT NULL,
  `SoLuong` int DEFAULT NULL,
  `DonGia` decimal(18,2) DEFAULT NULL,
  `ThanhTien` decimal(18,2) DEFAULT NULL,
  PRIMARY KEY (`MaChiTiet`),
  KEY `FK_CTHoaDon_HoaDon` (`MaHoaDon`),
  CONSTRAINT `FK_CTHoaDon_HoaDon` FOREIGN KEY (`MaHoaDon`) REFERENCES `hoadon` (`MaHoaDon`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=6 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_vietnamese_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `ct_hoadon`
--

LOCK TABLES `ct_hoadon` WRITE;
/*!40000 ALTER TABLE `ct_hoadon` DISABLE KEYS */;
INSERT INTO `ct_hoadon` VALUES (1,1,'dich_vu',1,'Khám Nội tổng quát',1,150000.00,150000.00),(3,3,'dich_vu',1,'Khám Nội tổng quát',1,150000.00,150000.00),(4,4,'dich_vu',1,'Khám Nội tổng quát',1,150000.00,150000.00),(5,5,'dich_vu',1,'Khám Nội tổng quát',1,150000.00,150000.00);
/*!40000 ALTER TABLE `ct_hoadon` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `dichvu`
--

DROP TABLE IF EXISTS `dichvu`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `dichvu` (
  `MaDichVu` int NOT NULL,
  `TenDichVu` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_vietnamese_ci NOT NULL,
  `Gia` decimal(18,2) DEFAULT NULL,
  `MaKhoa` int DEFAULT NULL,
  `madichvuyte` varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_vietnamese_ci NOT NULL,
  `loai_dich_vu` varchar(30) COLLATE utf8mb4_vietnamese_ci NOT NULL DEFAULT 'xet_nghiem',
  `don_vi_ket_qua` varchar(50) COLLATE utf8mb4_vietnamese_ci DEFAULT NULL,
  `gia_tri_tham_chieu_min` decimal(10,3) DEFAULT NULL,
  `gia_tri_tham_chieu_max` decimal(10,3) DEFAULT NULL,
  PRIMARY KEY (`MaDichVu`),
  KEY `MaKhoa` (`MaKhoa`),
  KEY `dichvu_loai_dich_vu_index` (`loai_dich_vu`),
  CONSTRAINT `dichvu_ibfk_1` FOREIGN KEY (`MaKhoa`) REFERENCES `khoa` (`MaKhoa`) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_vietnamese_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `dichvu`
--

LOCK TABLES `dichvu` WRITE;
/*!40000 ALTER TABLE `dichvu` DISABLE KEYS */;
INSERT INTO `dichvu` VALUES (1,'Khám Nội tổng quát',150000.00,1,'KB_NOI_TQ','xet_nghiem',NULL,NULL,NULL),(2,'Tổng phân tích tế bào máu ngoại vi',110000.00,10,'XN_HUYETHOC_01','xet_nghiem',NULL,NULL,NULL),(3,'Định lượng Glucose',45000.00,10,'XN_DUONG_HUYET','xet_nghiem',NULL,NULL,NULL),(4,'Siêu âm ổ bụng tổng quát',180000.00,11,'SA_BUNG','xet_nghiem',NULL,NULL,NULL),(5,'X-Quang ngực thẳng',140000.00,11,'XQ_NGUC','xet_nghiem',NULL,NULL,NULL),(6,'Nội soi dạ dày không đau',1200000.00,2,'NS_DADAY_ME','xet_nghiem',NULL,NULL,NULL),(7,'Tổng phân tích nước tiểu (10 thông số)',75000.00,10,'XN_NUOCTIEU_10','xet_nghiem',NULL,NULL,NULL),(8,'Điện tâm đồ (ECG)',100000.00,2,'ECG_01','xet_nghiem',NULL,NULL,NULL),(9,'Nội soi đại tràng',1500000.00,2,'NS_DAITRANG','xet_nghiem',NULL,NULL,NULL),(10,'Định lượng Acid Uric',60000.00,10,'XN_URIC','xet_nghiem',NULL,NULL,NULL),(11,'Xét nghiệm chức năng Gan (ALAT, ASAT)',100000.00,10,'XN_GAN','xet_nghiem',NULL,NULL,NULL),(12,'Xét nghiệm chức năng Thận (Ure, Creatinin)',100000.00,10,'XN_THAN','xet_nghiem',NULL,NULL,NULL),(13,'Định lượng HbA1c',155000.00,10,'XN_HBA1C','xet_nghiem',NULL,NULL,NULL),(14,'XN tìm virus Viêm gan B (HBsAg)',130000.00,10,'XN_HBSAG','xet_nghiem',NULL,NULL,NULL),(15,'Xét nghiệm Lipid máu (Cholesterol, Triglycerid)',180000.00,10,'XN_MORO_MAU','xet_nghiem',NULL,NULL,NULL),(16,'Siêu âm tuyến giáp',150000.00,11,'SA_GIAP','xet_nghiem',NULL,NULL,NULL),(17,'Siêu âm Doppler tim',450000.00,11,'SA_DOPPLER_TIM','xet_nghiem',NULL,NULL,NULL),(18,'Chụp CT-Scanner lồng ngực',1200000.00,11,'CT_NGUC','xet_nghiem',NULL,NULL,NULL),(19,'Chụp MRI cột sống cổ',2200000.00,11,'MRI_CO','xet_nghiem',NULL,NULL,NULL),(20,'Thay băng vết thương nhỏ',50000.00,3,'NGOAI_THAYBANG','xet_nghiem',NULL,NULL,NULL),(21,'Cắt chỉ vết thương',70000.00,3,'NGOAI_CATCHI','xet_nghiem',NULL,NULL,NULL),(22,'Siêu âm thai 4D',350000.00,5,'SA_THAI_4D','xet_nghiem',NULL,NULL,NULL),(23,'Khám chuyên khoa Nhi',150000.00,4,'KB_NHI','xet_nghiem',NULL,NULL,NULL);
/*!40000 ALTER TABLE `dichvu` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `dichvu_benh`
--

DROP TABLE IF EXISTS `dichvu_benh`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `dichvu_benh` (
  `MaDichVu` int NOT NULL,
  `MaBenh` int NOT NULL,
  KEY `MaBenh` (`MaBenh`),
  KEY `MaDichVu` (`MaDichVu`),
  CONSTRAINT `dichvu_benh_ibfk_1` FOREIGN KEY (`MaBenh`) REFERENCES `benh` (`MaBenh`) ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT `dichvu_benh_ibfk_2` FOREIGN KEY (`MaDichVu`) REFERENCES `dichvu` (`MaDichVu`) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_vietnamese_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `dichvu_benh`
--

LOCK TABLES `dichvu_benh` WRITE;
/*!40000 ALTER TABLE `dichvu_benh` DISABLE KEYS */;
INSERT INTO `dichvu_benh` VALUES (1,1),(2,3),(1,3),(3,5),(7,5),(6,6),(4,6),(8,4),(5,2),(2,2),(5,3),(12,4),(17,4),(13,5),(4,7),(12,7),(7,7),(10,15),(2,15),(14,12),(11,12),(4,12),(19,13);
/*!40000 ALTER TABLE `dichvu_benh` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `donthuoc`
--

DROP TABLE IF EXISTS `donthuoc`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `donthuoc` (
  `MaDonThuoc` int NOT NULL AUTO_INCREMENT,
  `MaLichKham` int NOT NULL,
  `MaBacSi` int NOT NULL,
  `NgayKe` datetime DEFAULT CURRENT_TIMESTAMP,
  `deleted_at` timestamp NULL DEFAULT NULL,
  `trang_thai` varchar(30) COLLATE utf8mb4_vietnamese_ci NOT NULL DEFAULT 'da_ky',
  `ly_do_override` text COLLATE utf8mb4_vietnamese_ci,
  PRIMARY KEY (`MaDonThuoc`),
  KEY `FK_DonThuoc_LichKham` (`MaLichKham`),
  KEY `donthuoc_deleted_at_index` (`deleted_at`),
  KEY `donthuoc_trang_thai_index` (`trang_thai`),
  CONSTRAINT `FK_DonThuoc_LichKham` FOREIGN KEY (`MaLichKham`) REFERENCES `lichkham` (`MaLichKham`)
) ENGINE=InnoDB AUTO_INCREMENT=9 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_vietnamese_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `donthuoc`
--

LOCK TABLES `donthuoc` WRITE;
/*!40000 ALTER TABLE `donthuoc` DISABLE KEYS */;
INSERT INTO `donthuoc` VALUES (1,6,4,'2026-05-20 12:30:34',NULL,'da_ky',NULL),(2,2,4,'2026-05-20 14:06:56',NULL,'da_ky',NULL),(3,8,3,'2026-05-22 10:36:36',NULL,'da_ky',NULL),(4,9,3,'2026-05-22 13:16:48',NULL,'da_ky',NULL),(6,11,3,'2026-05-23 07:30:52',NULL,'da_ky',NULL),(7,12,3,'2026-05-23 07:33:25',NULL,'da_ky',NULL),(8,14,3,'2026-05-24 02:13:26',NULL,'da_ky',NULL);
/*!40000 ALTER TABLE `donthuoc` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `ghi_chu_bo_sung`
--

DROP TABLE IF EXISTS `ghi_chu_bo_sung`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `ghi_chu_bo_sung` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `MaKetLuanKham` int NOT NULL,
  `MaBacSi` int DEFAULT NULL,
  `noi_dung` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `ky_luc` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `ghi_chu_bo_sung_maketluankham_index` (`MaKetLuanKham`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `ghi_chu_bo_sung`
--

LOCK TABLES `ghi_chu_bo_sung` WRITE;
/*!40000 ALTER TABLE `ghi_chu_bo_sung` DISABLE KEYS */;
/*!40000 ALTER TABLE `ghi_chu_bo_sung` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `giuongbenh`
--

DROP TABLE IF EXISTS `giuongbenh`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `giuongbenh` (
  `MaGiuong` int NOT NULL AUTO_INCREMENT,
  `MaPhong` int DEFAULT NULL,
  `TrangThai` varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_vietnamese_ci DEFAULT NULL,
  PRIMARY KEY (`MaGiuong`),
  KEY `FK_Giuong_PhongBenh` (`MaPhong`),
  CONSTRAINT `FK_Giuong_PhongBenh` FOREIGN KEY (`MaPhong`) REFERENCES `phongbenh` (`MaPhong`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_vietnamese_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `giuongbenh`
--

LOCK TABLES `giuongbenh` WRITE;
/*!40000 ALTER TABLE `giuongbenh` DISABLE KEYS */;
/*!40000 ALTER TABLE `giuongbenh` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `ho_so_cap_cuu`
--

DROP TABLE IF EXISTS `ho_so_cap_cuu`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `ho_so_cap_cuu` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `MaBenhNhan` int NOT NULL,
  `ma_tai_khoan_tiep_nhan` int DEFAULT NULL,
  `MaBacSi` int DEFAULT NULL,
  `mau_triage` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL,
  `glasgow_mo_mat` tinyint unsigned DEFAULT NULL,
  `glasgow_loi_noi` tinyint unsigned DEFAULT NULL,
  `glasgow_van_dong` tinyint unsigned DEFAULT NULL,
  `diem_glasgow` tinyint unsigned DEFAULT NULL,
  `nhiet_do` decimal(4,1) DEFAULT NULL,
  `huyet_ap_tam_thu` smallint DEFAULT NULL,
  `huyet_ap_tam_truong` smallint DEFAULT NULL,
  `nhip_tim` smallint DEFAULT NULL,
  `spo2` tinyint unsigned DEFAULT NULL,
  `mo_ta_ban_dau` text COLLATE utf8mb4_unicode_ci,
  `xu_tri_ban_dau` text COLLATE utf8mb4_unicode_ci,
  `ket_qua_dieu_tri` varchar(30) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'dang_cap_cuu',
  `thoi_diem_tiep_nhan` datetime NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `ho_so_cap_cuu_mabenhnhan_index` (`MaBenhNhan`),
  KEY `ho_so_cap_cuu_mau_triage_index` (`mau_triage`),
  KEY `ho_so_cap_cuu_ket_qua_dieu_tri_index` (`ket_qua_dieu_tri`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `ho_so_cap_cuu`
--

LOCK TABLES `ho_so_cap_cuu` WRITE;
/*!40000 ALTER TABLE `ho_so_cap_cuu` DISABLE KEYS */;
/*!40000 ALTER TABLE `ho_so_cap_cuu` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `hoadon`
--

DROP TABLE IF EXISTS `hoadon`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `hoadon` (
  `MaHoaDon` int NOT NULL AUTO_INCREMENT,
  `MaBenhNhan` int NOT NULL,
  `MaLichKham` int DEFAULT NULL,
  `MaNhapVien` int DEFAULT NULL,
  `LoaiHoaDon` varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_vietnamese_ci DEFAULT NULL,
  `TongTien` decimal(18,2) DEFAULT NULL,
  `GiamBHYT` decimal(18,2) DEFAULT NULL,
  `SoTienPhaiTra` decimal(18,2) DEFAULT NULL,
  `TrangThai` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_vietnamese_ci DEFAULT NULL,
  `NgayTao` datetime DEFAULT CURRENT_TIMESTAMP,
  `deleted_at` timestamp NULL DEFAULT NULL,
  `tuyen_kcb` varchar(30) COLLATE utf8mb4_vietnamese_ci DEFAULT NULL,
  `he_so_tuyen` decimal(4,2) NOT NULL DEFAULT '1.00',
  `da_quyet_toan_bhyt` tinyint(1) NOT NULL DEFAULT '0',
  `ngay_quyet_toan_bhyt` datetime DEFAULT NULL,
  `da_coc` decimal(18,2) NOT NULL DEFAULT '0.00',
  PRIMARY KEY (`MaHoaDon`),
  KEY `FK_HoaDon_benhnhan` (`MaBenhNhan`),
  KEY `FK_HoaDon_LichKham` (`MaLichKham`),
  KEY `FK_HoaDon_NhapVien` (`MaNhapVien`),
  KEY `hoadon_deleted_at_index` (`deleted_at`),
  KEY `hoadon_da_quyet_toan_bhyt_index` (`da_quyet_toan_bhyt`),
  CONSTRAINT `FK_HoaDon_benhnhan` FOREIGN KEY (`MaBenhNhan`) REFERENCES `benhnhan` (`MaBenhNhan`),
  CONSTRAINT `FK_HoaDon_LichKham` FOREIGN KEY (`MaLichKham`) REFERENCES `lichkham` (`MaLichKham`),
  CONSTRAINT `FK_HoaDon_NhapVien` FOREIGN KEY (`MaNhapVien`) REFERENCES `nhapvien` (`MaNhapVien`)
) ENGINE=InnoDB AUTO_INCREMENT=6 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_vietnamese_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `hoadon`
--

LOCK TABLES `hoadon` WRITE;
/*!40000 ALTER TABLE `hoadon` DISABLE KEYS */;
INSERT INTO `hoadon` VALUES (1,1,9,NULL,'khám_ngoại_trú',150000.00,0.00,150000.00,'paid','2026-05-22 13:16:48',NULL,NULL,1.00,0,NULL,0.00),(3,2,11,NULL,'khám_ngoại_trú',150000.00,0.00,150000.00,'paid','2026-05-23 07:30:52',NULL,NULL,1.00,0,NULL,0.00),(4,1,12,NULL,'khám_ngoại_trú',150000.00,0.00,150000.00,'paid','2026-05-23 07:33:25',NULL,NULL,1.00,0,NULL,0.00),(5,2,14,NULL,'khám_ngoại_trú',150000.00,0.00,150000.00,'paid','2026-05-24 02:13:26',NULL,NULL,1.00,0,NULL,0.00);
/*!40000 ALTER TABLE `hoadon` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `ketluankham`
--

DROP TABLE IF EXISTS `ketluankham`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `ketluankham` (
  `MaKetLuanKham` int NOT NULL AUTO_INCREMENT,
  `MaLichKham` int NOT NULL,
  `MaBacSi` int NOT NULL,
  `MaBenh` varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_vietnamese_ci DEFAULT NULL,
  `ChanDoan` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_vietnamese_ci DEFAULT NULL,
  `TinhTrang` text CHARACTER SET utf8mb4 COLLATE utf8mb4_vietnamese_ci,
  `HuongDieuTri` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_vietnamese_ci DEFAULT NULL,
  `NgayKetLuan` datetime DEFAULT NULL,
  `deleted_at` timestamp NULL DEFAULT NULL,
  `trang_thai` varchar(30) COLLATE utf8mb4_vietnamese_ci NOT NULL DEFAULT 'nhap',
  `ma_icd10_chinh` varchar(20) COLLATE utf8mb4_vietnamese_ci DEFAULT NULL,
  `dang_chinh_sua_boi` int DEFAULT NULL,
  `khoa_chinh_sua_luc` datetime DEFAULT NULL,
  `ky_luc` datetime DEFAULT NULL,
  `ngay_tai_kham` date DEFAULT NULL,
  PRIMARY KEY (`MaKetLuanKham`),
  KEY `FK_KetLuan_LichKham` (`MaLichKham`),
  KEY `FK_KetLuan_Benh` (`MaBenh`),
  KEY `ketluankham_deleted_at_index` (`deleted_at`),
  KEY `ketluankham_trang_thai_index` (`trang_thai`),
  KEY `ketluankham_ma_icd10_chinh_index` (`ma_icd10_chinh`),
  KEY `ketluankham_ngay_tai_kham_index` (`ngay_tai_kham`),
  CONSTRAINT `FK_KetLuan_LichKham` FOREIGN KEY (`MaLichKham`) REFERENCES `lichkham` (`MaLichKham`)
) ENGINE=InnoDB AUTO_INCREMENT=8 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_vietnamese_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `ketluankham`
--

LOCK TABLES `ketluankham` WRITE;
/*!40000 ALTER TABLE `ketluankham` DISABLE KEYS */;
INSERT INTO `ketluankham` VALUES (1,6,4,'1','cảm thông thường','nhiệt độ cao','Kê đơn thuốc','2026-05-20 12:30:34',NULL,'nhap',NULL,NULL,NULL,NULL,NULL),(2,2,4,'1','cảm lạnh','nhiệt độ hiện tại 28 độ','Kê đơn thuốc','2026-05-20 14:06:56',NULL,'nhap',NULL,NULL,NULL,NULL,NULL),(3,8,3,'1','cảm lạnh thông thường','sốt 38 độ','Kê đơn thuốc','2026-05-22 10:36:36',NULL,'nhap',NULL,NULL,NULL,NULL,NULL),(4,9,3,'1','Cảm lạnh có thể uống thuốc và chuyền nước','Sốt 38 độ','Kê đơn thuốc','2026-05-22 13:16:48',NULL,'nhap',NULL,NULL,NULL,NULL,NULL),(5,11,3,'2','viêm','ho liên tục','Kê đơn thuốc','2026-05-23 07:30:52',NULL,'nhap',NULL,NULL,NULL,NULL,NULL),(6,12,3,'5','đái','đái','Kê đơn thuốc','2026-05-23 07:33:25',NULL,'nhap',NULL,NULL,NULL,NULL,NULL),(7,14,3,'1','cảm lạnh','sốt','Kê đơn thuốc','2026-05-24 02:13:26',NULL,'nhap',NULL,NULL,NULL,NULL,NULL);
/*!40000 ALTER TABLE `ketluankham` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `ketluannoitru`
--

DROP TABLE IF EXISTS `ketluannoitru`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `ketluannoitru` (
  `MaKetLuanNoiTru` int NOT NULL AUTO_INCREMENT,
  `MaNhapVien` int NOT NULL,
  `MaBacSi` int NOT NULL,
  `NgayKetLuan` datetime DEFAULT CURRENT_TIMESTAMP,
  `DienBienBenh` text CHARACTER SET utf8mb4 COLLATE utf8mb4_vietnamese_ci,
  `HuongDieuTriTiepTheo` text CHARACTER SET utf8mb4 COLLATE utf8mb4_vietnamese_ci,
  `GhiChu` text CHARACTER SET utf8mb4 COLLATE utf8mb4_vietnamese_ci,
  PRIMARY KEY (`MaKetLuanNoiTru`),
  KEY `FK_KLNT_NhapVien` (`MaNhapVien`),
  KEY `FK_KLNT_BacSi` (`MaBacSi`),
  CONSTRAINT `FK_KLNT_BacSi` FOREIGN KEY (`MaBacSi`) REFERENCES `bacsi` (`MaBacSi`),
  CONSTRAINT `FK_KLNT_NhapVien` FOREIGN KEY (`MaNhapVien`) REFERENCES `nhapvien` (`MaNhapVien`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_vietnamese_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `ketluannoitru`
--

LOCK TABLES `ketluannoitru` WRITE;
/*!40000 ALTER TABLE `ketluannoitru` DISABLE KEYS */;
/*!40000 ALTER TABLE `ketluannoitru` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `khoa`
--

DROP TABLE IF EXISTS `khoa`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `khoa` (
  `MaKhoa` int NOT NULL,
  `TenKhoa` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_vietnamese_ci NOT NULL,
  `machuyenkhoa` varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_vietnamese_ci NOT NULL,
  PRIMARY KEY (`MaKhoa`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_vietnamese_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `khoa`
--

LOCK TABLES `khoa` WRITE;
/*!40000 ALTER TABLE `khoa` DISABLE KEYS */;
INSERT INTO `khoa` VALUES (1,'Khoa Khám bệnh','KB'),(2,'Khoa Nội','NOI'),(3,'Khoa Ngoại','NGOAI'),(4,'Khoa Nhi','NHI'),(5,'Khoa Sản phụ khoa','SAN'),(6,'Khoa Mắt','MAT'),(7,'Khoa Tai Mũi Họng','TMH'),(8,'Khoa Răng Hàm Mặt','RHM'),(9,'Khoa Da liễu','DL'),(10,'Khoa Xét nghiệm','XN'),(11,'Khoa Chẩn đoán hình ảnh','CDHA'),(12,'Khoa Cấp cứu','CC'),(13,'Khoa Dinh dưỡng','DD'),(14,'Khoa Phục hồi chức năng','PHCN');
/*!40000 ALTER TABLE `khoa` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `lichkham`
--

DROP TABLE IF EXISTS `lichkham`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `lichkham` (
  `MaLichKham` int NOT NULL AUTO_INCREMENT,
  `MaBenhNhan` int DEFAULT NULL,
  `SoThuTu` int DEFAULT NULL,
  `TrangThai` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_vietnamese_ci DEFAULT NULL,
  `TrangThaiThanhToan` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_vietnamese_ci DEFAULT NULL,
  `TongTien` decimal(18,2) NOT NULL DEFAULT '0.00',
  `ThoiDiemCheckIn` datetime DEFAULT NULL,
  `ThoiDiemCheckOut` datetime DEFAULT NULL,
  `MaNhanVienCheckIn` int DEFAULT NULL,
  `MaLichLamViec` int DEFAULT NULL,
  `deleted_at` timestamp NULL DEFAULT NULL,
  `la_uu_tien` tinyint(1) NOT NULL DEFAULT '0',
  `doi_tuong_uu_tien` varchar(50) COLLATE utf8mb4_vietnamese_ci DEFAULT NULL,
  `den_tre` tinyint(1) NOT NULL DEFAULT '0',
  `bat_dau_kham_luc` datetime DEFAULT NULL,
  `hoan_thanh_luc` datetime DEFAULT NULL,
  `loai_kham` varchar(30) COLLATE utf8mb4_vietnamese_ci NOT NULL DEFAULT 'moi',
  `lich_hen_goc_id` int DEFAULT NULL,
  `tien_coc` decimal(18,2) NOT NULL DEFAULT '0.00',
  `trang_thai_coc` varchar(30) COLLATE utf8mb4_vietnamese_ci DEFAULT NULL,
  `khoa_idempotency_coc` varchar(64) COLLATE utf8mb4_vietnamese_ci DEFAULT NULL,
  `ly_do_huy` varchar(255) COLLATE utf8mb4_vietnamese_ci DEFAULT NULL,
  `nguoi_huy` int DEFAULT NULL,
  PRIMARY KEY (`MaLichKham`),
  UNIQUE KEY `lichkham_khoa_idempotency_coc_unique` (`khoa_idempotency_coc`),
  KEY `MaBenhNhan` (`MaBenhNhan`),
  KEY `MaNhanVienCheckIn` (`MaNhanVienCheckIn`),
  KEY `MaLichLamViec` (`MaLichLamViec`),
  KEY `lichkham_deleted_at_index` (`deleted_at`),
  KEY `lichkham_la_uu_tien_index` (`la_uu_tien`),
  KEY `lichkham_lich_hen_goc_id_index` (`lich_hen_goc_id`),
  CONSTRAINT `lichkham_ibfk_1` FOREIGN KEY (`MaBenhNhan`) REFERENCES `benhnhan` (`MaBenhNhan`),
  CONSTRAINT `lichkham_ibfk_2` FOREIGN KEY (`MaNhanVienCheckIn`) REFERENCES `nhanviencheckin` (`MaNhanVien`),
  CONSTRAINT `lichkham_ibfk_3` FOREIGN KEY (`MaLichLamViec`) REFERENCES `lichlamviec` (`MaLichLamViec`)
) ENGINE=InnoDB AUTO_INCREMENT=15 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_vietnamese_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `lichkham`
--

LOCK TABLES `lichkham` WRITE;
/*!40000 ALTER TABLE `lichkham` DISABLE KEYS */;
INSERT INTO `lichkham` VALUES (1,1,1,'rejected','unpaid',150000.00,NULL,NULL,NULL,5,NULL,0,NULL,0,NULL,NULL,'moi',NULL,0.00,NULL,NULL,NULL,NULL),(2,1,2,'completed','unpaid',150000.00,NULL,NULL,NULL,5,NULL,0,NULL,0,NULL,NULL,'moi',NULL,0.00,NULL,NULL,NULL,NULL),(3,2,2,'rejected','unpaid',150000.00,NULL,NULL,NULL,5,NULL,0,NULL,0,NULL,NULL,'moi',NULL,0.00,NULL,NULL,NULL,NULL),(4,2,2,'cancelled','unpaid',150000.00,NULL,NULL,NULL,5,NULL,0,NULL,0,NULL,NULL,'moi',NULL,0.00,NULL,NULL,NULL,NULL),(5,2,2,'cancelled','unpaid',150000.00,NULL,NULL,NULL,5,NULL,0,NULL,0,NULL,NULL,'moi',NULL,0.00,NULL,NULL,NULL,NULL),(6,2,2,'completed','unpaid',150000.00,NULL,NULL,NULL,5,NULL,0,NULL,0,NULL,NULL,'moi',NULL,0.00,NULL,NULL,NULL,NULL),(7,2,1,'confirmed','unpaid',150000.00,NULL,NULL,NULL,6,NULL,0,NULL,0,NULL,NULL,'moi',NULL,0.00,NULL,NULL,NULL,NULL),(8,2,1,'completed','unpaid',150000.00,NULL,NULL,NULL,8,NULL,0,NULL,0,NULL,NULL,'moi',NULL,0.00,NULL,NULL,NULL,NULL),(9,1,2,'completed','unpaid',150000.00,NULL,NULL,NULL,8,NULL,0,NULL,0,NULL,NULL,'moi',NULL,0.00,NULL,NULL,NULL,NULL),(10,3,3,'confirmed','unpaid',150000.00,NULL,NULL,NULL,8,NULL,0,NULL,0,NULL,NULL,'moi',NULL,0.00,NULL,NULL,NULL,NULL),(11,2,1,'completed','unpaid',150000.00,'2026-05-23 06:08:03',NULL,NULL,9,NULL,0,NULL,0,NULL,NULL,'moi',NULL,0.00,NULL,NULL,NULL,NULL),(12,1,2,'completed','unpaid',150000.00,'2026-05-23 06:30:29',NULL,NULL,9,NULL,0,NULL,0,NULL,NULL,'moi',NULL,0.00,NULL,NULL,NULL,NULL),(13,3,3,'examining','unpaid',150000.00,'2026-05-23 06:49:22',NULL,NULL,9,NULL,0,NULL,0,NULL,NULL,'moi',NULL,0.00,NULL,NULL,NULL,NULL),(14,2,1,'completed','unpaid',150000.00,'2026-05-24 02:11:50',NULL,NULL,10,NULL,0,NULL,0,NULL,NULL,'moi',NULL,0.00,NULL,NULL,NULL,NULL);
/*!40000 ALTER TABLE `lichkham` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `lichlamviec`
--

DROP TABLE IF EXISTS `lichlamviec`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `lichlamviec` (
  `MaLichLamViec` int NOT NULL AUTO_INCREMENT,
  `MaBacSi` int NOT NULL,
  `Ngay` date NOT NULL,
  `MaCa` int NOT NULL,
  `MaPhong` int NOT NULL,
  `trang_thai` varchar(30) COLLATE utf8mb4_vietnamese_ci NOT NULL DEFAULT 'hoat_dong',
  `ghi_chu` varchar(255) COLLATE utf8mb4_vietnamese_ci DEFAULT NULL,
  PRIMARY KEY (`MaLichLamViec`),
  UNIQUE KEY `lichlamviec_bacsi_ngay_ca_unique` (`MaBacSi`,`Ngay`,`MaCa`),
  KEY `FK_LichLamViec_CaKham` (`MaCa`),
  KEY `FK_LichLamViec_PhongKham` (`MaPhong`),
  KEY `lichlamviec_trang_thai_index` (`trang_thai`),
  CONSTRAINT `FK_LichLamViec_CaKham` FOREIGN KEY (`MaCa`) REFERENCES `cakham` (`MaCa`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `FK_LichLamViec_PhongKham` FOREIGN KEY (`MaPhong`) REFERENCES `phongkham` (`MaPhong`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=13 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_vietnamese_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `lichlamviec`
--

LOCK TABLES `lichlamviec` WRITE;
/*!40000 ALTER TABLE `lichlamviec` DISABLE KEYS */;
INSERT INTO `lichlamviec` VALUES (1,3,'2026-05-14',2,1,'hoat_dong',NULL),(2,3,'2026-05-15',5,3,'hoat_dong',NULL),(4,3,'2026-05-14',5,1,'hoat_dong',NULL),(5,4,'2026-05-20',5,1,'hoat_dong',NULL),(6,3,'2026-05-21',5,1,'hoat_dong',NULL),(7,5,'2026-05-22',5,1,'hoat_dong',NULL),(8,3,'2026-05-22',5,3,'hoat_dong',NULL),(9,3,'2026-05-23',5,1,'hoat_dong',NULL),(10,3,'2026-05-24',5,1,'hoat_dong',NULL),(11,5,'2026-05-24',5,4,'hoat_dong',NULL),(12,3,'2026-05-25',5,1,'hoat_dong',NULL);
/*!40000 ALTER TABLE `lichlamviec` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `lo_thuoc`
--

DROP TABLE IF EXISTS `lo_thuoc`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `lo_thuoc` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `MaThuoc` int NOT NULL,
  `so_lo` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `nha_cung_cap` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `ngay_san_xuat` date DEFAULT NULL,
  `ngay_het_han` date NOT NULL,
  `so_don_vi_nhap` int NOT NULL,
  `so_don_vi_ton` int NOT NULL,
  `gia_nhap` decimal(18,2) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `lo_thuoc_mathuoc_index` (`MaThuoc`),
  KEY `lo_thuoc_ngay_het_han_index` (`ngay_het_han`),
  KEY `lo_thuoc_so_don_vi_ton_index` (`so_don_vi_ton`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `lo_thuoc`
--

LOCK TABLES `lo_thuoc` WRITE;
/*!40000 ALTER TABLE `lo_thuoc` DISABLE KEYS */;
/*!40000 ALTER TABLE `lo_thuoc` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `migrations`
--

DROP TABLE IF EXISTS `migrations`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `migrations` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `migration` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `batch` int NOT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=20 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `migrations`
--

LOCK TABLES `migrations` WRITE;
/*!40000 ALTER TABLE `migrations` DISABLE KEYS */;
INSERT INTO `migrations` VALUES (1,'0001_01_01_000000_create_users_table',1),(2,'0001_01_01_000001_create_cache_table',1),(3,'0001_01_01_000002_create_jobs_table',1),(4,'2026_05_24_000000_add_otp_columns_to_taikhoan',2),(5,'2026_11_27_000001_add_token_expiration_to_taikhoan',3),(6,'2026_11_27_000002_create_audit_log_and_soft_deletes',4),(7,'2026_11_27_000003_create_sinh_hieu_table',5),(8,'2026_11_27_000004_add_lock_and_sign_to_ketluankham',6),(9,'2026_11_27_000005_add_priority_and_critical_value_to_phieuchidinh',7),(10,'2026_11_27_000006_create_slot_kham_table',8),(11,'2026_11_27_000007_add_queue_priority_and_timing_to_lichkham',9),(12,'2026_11_27_000008_create_kho_duoc_fefo_tables',10),(13,'2026_11_27_000009_add_lab_and_cdha_fields',11),(14,'2026_11_27_000010_add_inpatient_orders_and_discharge_fields',12),(15,'2026_11_27_000011_add_bhyt_tuyen_and_settlement_to_hoadon',13),(16,'2026_11_27_000012_add_deposit_policy_and_followup_fields',14),(17,'2026_11_27_000013_create_notifications_and_emergency_tables',15),(18,'2026_11_27_000014_create_so_kham_benh_table',16),(19,'2026_11_27_000015_fix_legacy_schema_for_real_world',17);
/*!40000 ALTER TABLE `migrations` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `nhanviencheckin`
--

DROP TABLE IF EXISTS `nhanviencheckin`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `nhanviencheckin` (
  `MaNhanVien` int NOT NULL AUTO_INCREMENT,
  `MaTaiKhoan` int DEFAULT NULL,
  `Ho` varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_vietnamese_ci NOT NULL,
  `Ten` varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_vietnamese_ci NOT NULL,
  `SDT` varchar(15) CHARACTER SET utf8mb4 COLLATE utf8mb4_vietnamese_ci DEFAULT NULL,
  `Email` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_vietnamese_ci DEFAULT NULL,
  `TrangThai` varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_vietnamese_ci DEFAULT NULL,
  PRIMARY KEY (`MaNhanVien`),
  KEY `fk_nhanvien_taikhoan` (`MaTaiKhoan`),
  CONSTRAINT `fk_nhanvien_taikhoan` FOREIGN KEY (`MaTaiKhoan`) REFERENCES `taikhoan` (`MaTaiKhoan`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_vietnamese_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `nhanviencheckin`
--

LOCK TABLES `nhanviencheckin` WRITE;
/*!40000 ALTER TABLE `nhanviencheckin` DISABLE KEYS */;
/*!40000 ALTER TABLE `nhanviencheckin` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `nhanvienthungan`
--

DROP TABLE IF EXISTS `nhanvienthungan`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `nhanvienthungan` (
  `MaThuNgan` int NOT NULL AUTO_INCREMENT,
  `MaTaiKhoan` int DEFAULT NULL,
  `Ho` varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_vietnamese_ci NOT NULL,
  `Ten` varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_vietnamese_ci NOT NULL,
  `SDT` varchar(15) CHARACTER SET utf8mb4 COLLATE utf8mb4_vietnamese_ci DEFAULT NULL,
  `Email` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_vietnamese_ci DEFAULT NULL,
  `TrangThai` varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_vietnamese_ci DEFAULT NULL,
  `NgayBatDauLam` datetime DEFAULT NULL,
  PRIMARY KEY (`MaThuNgan`),
  UNIQUE KEY `Email` (`Email`),
  KEY `fk_thungan_taikhoan` (`MaTaiKhoan`),
  CONSTRAINT `fk_thungan_taikhoan` FOREIGN KEY (`MaTaiKhoan`) REFERENCES `taikhoan` (`MaTaiKhoan`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_vietnamese_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `nhanvienthungan`
--

LOCK TABLES `nhanvienthungan` WRITE;
/*!40000 ALTER TABLE `nhanvienthungan` DISABLE KEYS */;
/*!40000 ALTER TABLE `nhanvienthungan` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `nhapvien`
--

DROP TABLE IF EXISTS `nhapvien`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `nhapvien` (
  `MaNhapVien` int NOT NULL AUTO_INCREMENT,
  `MaLichKham` int NOT NULL,
  `MaGiuong` int DEFAULT NULL,
  `NgayNhap` datetime DEFAULT CURRENT_TIMESTAMP,
  `LyDo` text CHARACTER SET utf8mb4 COLLATE utf8mb4_vietnamese_ci,
  `TrangThai` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_vietnamese_ci DEFAULT NULL,
  `nguon_nhap_vien` varchar(30) COLLATE utf8mb4_vietnamese_ci NOT NULL DEFAULT 'ngoai_tru',
  `ma_icd10_chinh` varchar(20) COLLATE utf8mb4_vietnamese_ci DEFAULT NULL,
  PRIMARY KEY (`MaNhapVien`),
  KEY `FK_NhapVien_LichKham` (`MaLichKham`),
  KEY `FK_NhapVien_Giuong` (`MaGiuong`),
  CONSTRAINT `FK_NhapVien_Giuong` FOREIGN KEY (`MaGiuong`) REFERENCES `giuongbenh` (`MaGiuong`),
  CONSTRAINT `FK_NhapVien_LichKham` FOREIGN KEY (`MaLichKham`) REFERENCES `lichkham` (`MaLichKham`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_vietnamese_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `nhapvien`
--

LOCK TABLES `nhapvien` WRITE;
/*!40000 ALTER TABLE `nhapvien` DISABLE KEYS */;
/*!40000 ALTER TABLE `nhapvien` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `phauthuat`
--

DROP TABLE IF EXISTS `phauthuat`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `phauthuat` (
  `MaPhauThuat` int NOT NULL AUTO_INCREMENT,
  `MaKetLuanKham` int NOT NULL,
  `MaNhapVien` int DEFAULT NULL,
  `TenPhauThuat` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_vietnamese_ci NOT NULL,
  `LoaiPhauThuat` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_vietnamese_ci DEFAULT NULL,
  `TrangThai` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_vietnamese_ci DEFAULT NULL,
  `NgayThucHien` datetime DEFAULT NULL,
  PRIMARY KEY (`MaPhauThuat`),
  KEY `FK_PhauThuat_KetLuan` (`MaKetLuanKham`),
  KEY `FK_PhauThuat_NhapVien` (`MaNhapVien`),
  CONSTRAINT `FK_PhauThuat_KetLuan` FOREIGN KEY (`MaKetLuanKham`) REFERENCES `ketluankham` (`MaKetLuanKham`) ON UPDATE CASCADE,
  CONSTRAINT `FK_PhauThuat_NhapVien` FOREIGN KEY (`MaNhapVien`) REFERENCES `nhapvien` (`MaNhapVien`) ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_vietnamese_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `phauthuat`
--

LOCK TABLES `phauthuat` WRITE;
/*!40000 ALTER TABLE `phauthuat` DISABLE KEYS */;
/*!40000 ALTER TABLE `phauthuat` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `phieuchidinh`
--

DROP TABLE IF EXISTS `phieuchidinh`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `phieuchidinh` (
  `MaPhieu` int NOT NULL AUTO_INCREMENT,
  `MaLichKham` int NOT NULL,
  `MaBacSi` int NOT NULL,
  `NgayChiDinh` datetime DEFAULT CURRENT_TIMESTAMP,
  `TrangThai` varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_vietnamese_ci DEFAULT NULL,
  `GhiChu` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_vietnamese_ci DEFAULT NULL,
  `deleted_at` timestamp NULL DEFAULT NULL,
  `ma_bac_si_chi_dinh` int DEFAULT NULL,
  `muc_uu_tien` varchar(20) COLLATE utf8mb4_vietnamese_ci NOT NULL DEFAULT 'thuong',
  `la_gia_tri_nguy_hiem` tinyint(1) NOT NULL DEFAULT '0',
  `bs_da_nhan_luc` datetime DEFAULT NULL,
  PRIMARY KEY (`MaPhieu`),
  KEY `FK_PhieuChiDinh_LichKham` (`MaLichKham`),
  KEY `phieuchidinh_deleted_at_index` (`deleted_at`),
  KEY `phieuchidinh_ma_bac_si_chi_dinh_index` (`ma_bac_si_chi_dinh`),
  KEY `phieuchidinh_muc_uu_tien_index` (`muc_uu_tien`),
  KEY `phieuchidinh_la_gia_tri_nguy_hiem_index` (`la_gia_tri_nguy_hiem`),
  CONSTRAINT `FK_PhieuChiDinh_LichKham` FOREIGN KEY (`MaLichKham`) REFERENCES `lichkham` (`MaLichKham`)
) ENGINE=InnoDB AUTO_INCREMENT=10 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_vietnamese_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `phieuchidinh`
--

LOCK TABLES `phieuchidinh` WRITE;
/*!40000 ALTER TABLE `phieuchidinh` DISABLE KEYS */;
INSERT INTO `phieuchidinh` VALUES (2,7,5,'2026-05-21 12:27:16','completed','Bệnh nhân có dấu hiệu không đông máu',NULL,NULL,'thuong',0,NULL),(3,8,5,'2026-05-22 08:58:48','completed','cần xét nghiệm máu',NULL,NULL,'thuong',0,NULL),(4,8,5,'2026-05-22 10:11:56','processing','check đi bạn có gì gửi tôi dữ liệu',NULL,NULL,'thuong',0,NULL),(5,8,5,'2026-05-22 10:16:01','completed',NULL,NULL,NULL,'thuong',0,NULL),(6,8,5,'2026-05-22 10:18:12','completed',NULL,NULL,NULL,'thuong',0,NULL),(7,8,5,'2026-05-22 10:31:30','pending',NULL,NULL,NULL,'thuong',0,NULL),(8,9,5,'2026-05-22 13:13:25','completed','bệnh nhân cần xét nghiệm máu',NULL,NULL,'thuong',0,NULL),(9,14,5,'2026-05-24 02:12:12','completed','xét nghiệm máu',NULL,NULL,'thuong',0,NULL);
/*!40000 ALTER TABLE `phieuchidinh` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `phongbenh`
--

DROP TABLE IF EXISTS `phongbenh`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `phongbenh` (
  `MaPhong` int NOT NULL AUTO_INCREMENT,
  `TenPhong` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_vietnamese_ci NOT NULL,
  `LoaiPhong` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_vietnamese_ci DEFAULT NULL,
  `GiaPhong` decimal(18,2) DEFAULT NULL,
  PRIMARY KEY (`MaPhong`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_vietnamese_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `phongbenh`
--

LOCK TABLES `phongbenh` WRITE;
/*!40000 ALTER TABLE `phongbenh` DISABLE KEYS */;
/*!40000 ALTER TABLE `phongbenh` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `phongkham`
--

DROP TABLE IF EXISTS `phongkham`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `phongkham` (
  `MaPhong` int NOT NULL AUTO_INCREMENT,
  `TenPhong` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_vietnamese_ci NOT NULL,
  `MaKhoa` int DEFAULT NULL,
  `Khu` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_vietnamese_ci DEFAULT NULL,
  PRIMARY KEY (`MaPhong`),
  KEY `phongkham_makhoa_idx` (`MaKhoa`)
) ENGINE=InnoDB AUTO_INCREMENT=5 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_vietnamese_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `phongkham`
--

LOCK TABLES `phongkham` WRITE;
/*!40000 ALTER TABLE `phongkham` DISABLE KEYS */;
INSERT INTO `phongkham` VALUES (1,'Phong 101',NULL,'Tầng 1 - Phòng Khám Ngoại Trú'),(3,'Phong 102',NULL,'Tầng 1 - Phòng Khám Ngoại Trú'),(4,'Phòng 201',NULL,'Tầng 2 - Phòng Khám Khoa Nội');
/*!40000 ALTER TABLE `phongkham` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `sinh_hieu`
--

DROP TABLE IF EXISTS `sinh_hieu`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `sinh_hieu` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `MaLichKham` int NOT NULL,
  `ma_tai_khoan_yta` int DEFAULT NULL,
  `nhiet_do` decimal(4,1) DEFAULT NULL,
  `huyet_ap_tam_thu` smallint DEFAULT NULL,
  `huyet_ap_tam_truong` smallint DEFAULT NULL,
  `nhip_tim` smallint DEFAULT NULL,
  `nhip_tho` smallint DEFAULT NULL,
  `spo2` tinyint unsigned DEFAULT NULL,
  `can_nang` decimal(5,2) DEFAULT NULL,
  `chieu_cao` decimal(5,1) DEFAULT NULL,
  `bmi` decimal(4,1) DEFAULT NULL,
  `diem_dau` tinyint unsigned DEFAULT NULL,
  `di_ung` text COLLATE utf8mb4_unicode_ci,
  `ly_do_kham` text COLLATE utf8mb4_unicode_ci,
  `ghi_chu` text COLLATE utf8mb4_unicode_ci,
  `thoi_diem_do` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `sinh_hieu_malichkham_unique` (`MaLichKham`),
  KEY `sinh_hieu_ma_tai_khoan_yta_index` (`ma_tai_khoan_yta`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `sinh_hieu`
--

LOCK TABLES `sinh_hieu` WRITE;
/*!40000 ALTER TABLE `sinh_hieu` DISABLE KEYS */;
/*!40000 ALTER TABLE `sinh_hieu` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `slot_kham`
--

DROP TABLE IF EXISTS `slot_kham`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `slot_kham` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `MaLichLamViec` int NOT NULL,
  `gio_bat_dau` time NOT NULL,
  `gio_ket_thuc` time NOT NULL,
  `kenh` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'online',
  `trang_thai` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'trong',
  `khoa_boi` int DEFAULT NULL,
  `het_han_khoa` datetime DEFAULT NULL,
  `MaLichKham` int DEFAULT NULL,
  `mo_cho_online_luc` datetime DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `slot_kham_malichlamviec_gio_bat_dau_unique` (`MaLichLamViec`,`gio_bat_dau`),
  KEY `slot_kham_malichlamviec_index` (`MaLichLamViec`),
  KEY `slot_kham_kenh_index` (`kenh`),
  KEY `slot_kham_trang_thai_index` (`trang_thai`),
  KEY `slot_kham_het_han_khoa_index` (`het_han_khoa`),
  KEY `slot_kham_malichkham_index` (`MaLichKham`)
) ENGINE=InnoDB AUTO_INCREMENT=17 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `slot_kham`
--

LOCK TABLES `slot_kham` WRITE;
/*!40000 ALTER TABLE `slot_kham` DISABLE KEYS */;
INSERT INTO `slot_kham` VALUES (1,12,'07:00:00','07:15:00','online','da_qua',NULL,NULL,NULL,NULL,'2026-11-26 22:44:29','2026-11-26 22:44:31'),(2,12,'07:15:00','07:30:00','online','da_qua',NULL,NULL,NULL,NULL,'2026-11-26 22:44:29','2026-11-26 22:44:31'),(3,12,'07:30:00','07:45:00','online','da_qua',NULL,NULL,NULL,NULL,'2026-11-26 22:44:29','2026-11-26 22:44:31'),(4,12,'07:45:00','08:00:00','online','da_qua',NULL,NULL,NULL,NULL,'2026-11-26 22:44:29','2026-11-26 22:44:31'),(5,12,'08:00:00','08:15:00','online','da_qua',NULL,NULL,NULL,NULL,'2026-11-26 22:44:29','2026-11-26 22:44:31'),(6,12,'08:15:00','08:30:00','online','da_qua',NULL,NULL,NULL,NULL,'2026-11-26 22:44:29','2026-11-26 22:44:31'),(7,12,'08:30:00','08:45:00','online','da_qua',NULL,NULL,NULL,NULL,'2026-11-26 22:44:29','2026-11-26 22:44:31'),(8,12,'08:45:00','09:00:00','online','da_qua',NULL,NULL,NULL,NULL,'2026-11-26 22:44:29','2026-11-26 22:44:31'),(9,12,'09:00:00','09:15:00','online','da_qua',NULL,NULL,NULL,NULL,'2026-11-26 22:44:29','2026-11-26 22:44:31'),(10,12,'09:15:00','09:30:00','online','da_qua',NULL,NULL,NULL,NULL,'2026-11-26 22:44:29','2026-11-26 22:44:31'),(11,12,'09:30:00','09:45:00','online','da_qua',NULL,NULL,NULL,NULL,'2026-11-26 22:44:29','2026-11-26 22:44:31'),(12,12,'09:45:00','10:00:00','online','da_qua',NULL,NULL,NULL,NULL,'2026-11-26 22:44:29','2026-11-26 22:44:31'),(13,12,'10:00:00','10:15:00','online','da_qua',NULL,NULL,NULL,NULL,'2026-11-26 22:44:29','2026-11-26 22:44:31'),(14,12,'10:15:00','10:30:00','online','da_qua',NULL,NULL,NULL,NULL,'2026-11-26 22:44:29','2026-11-26 22:44:31'),(15,12,'10:30:00','10:45:00','online','da_qua',NULL,NULL,NULL,NULL,'2026-11-26 22:44:29','2026-11-26 22:44:31'),(16,12,'10:45:00','11:00:00','online','da_qua',NULL,NULL,NULL,NULL,'2026-11-26 22:44:29','2026-11-26 22:44:31');
/*!40000 ALTER TABLE `slot_kham` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `so_kham_benh`
--

DROP TABLE IF EXISTS `so_kham_benh`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `so_kham_benh` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `MaBenhNhan` int NOT NULL,
  `ma_so_kham` varchar(30) COLLATE utf8mb4_unicode_ci NOT NULL,
  `ngay_cap` date NOT NULL,
  `nhom_mau` varchar(10) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `tien_su_benh` text COLLATE utf8mb4_unicode_ci,
  `tien_su_di_ung` text COLLATE utf8mb4_unicode_ci,
  `nguoi_lien_he_khan` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `sdt_khan_cap` varchar(20) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `ghi_chu` text COLLATE utf8mb4_unicode_ci,
  `trang_thai` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'hoat_dong',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `so_kham_benh_mabenhnhan_unique` (`MaBenhNhan`),
  UNIQUE KEY `so_kham_benh_ma_so_kham_unique` (`ma_so_kham`)
) ENGINE=InnoDB AUTO_INCREMENT=4 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `so_kham_benh`
--

LOCK TABLES `so_kham_benh` WRITE;
/*!40000 ALTER TABLE `so_kham_benh` DISABLE KEYS */;
INSERT INTO `so_kham_benh` VALUES (1,1,'SKB-000001','2026-11-27',NULL,NULL,NULL,NULL,NULL,NULL,'hoat_dong','2026-11-27 03:13:15','2026-11-27 03:13:15'),(2,2,'SKB-000002','2026-11-27',NULL,NULL,NULL,NULL,NULL,NULL,'hoat_dong','2026-11-27 03:13:15','2026-11-27 03:13:15'),(3,3,'SKB-000003','2026-11-27',NULL,NULL,NULL,NULL,NULL,NULL,'hoat_dong','2026-11-27 03:13:15','2026-11-27 03:13:15');
/*!40000 ALTER TABLE `so_kham_benh` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `taikhoan`
--

DROP TABLE IF EXISTS `taikhoan`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `taikhoan` (
  `MaTaiKhoan` int NOT NULL AUTO_INCREMENT,
  `sdt` varchar(15) COLLATE utf8mb4_vietnamese_ci NOT NULL,
  `email` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_vietnamese_ci NOT NULL,
  `MatKhau` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_vietnamese_ci NOT NULL,
  `VaiTro` varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_vietnamese_ci NOT NULL,
  `AccessToken` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_vietnamese_ci DEFAULT NULL,
  `token_expires_at` datetime DEFAULT NULL,
  `refresh_token` varchar(255) COLLATE utf8mb4_vietnamese_ci DEFAULT NULL,
  `refresh_token_expires_at` datetime DEFAULT NULL,
  `otp_reset_code` varchar(6) CHARACTER SET utf8mb4 COLLATE utf8mb4_vietnamese_ci DEFAULT NULL,
  `otp_reset_expires_at` datetime DEFAULT NULL,
  `trangthaihoatdong` varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_vietnamese_ci DEFAULT NULL,
  `dangnhaplancuoi` datetime DEFAULT NULL,
  `ngaytao` datetime DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`MaTaiKhoan`),
  UNIQUE KEY `email` (`email`),
  UNIQUE KEY `taikhoan_sdt_unique` (`sdt`)
) ENGINE=InnoDB AUTO_INCREMENT=20 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_vietnamese_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `taikhoan`
--

LOCK TABLES `taikhoan` WRITE;
/*!40000 ALTER TABLE `taikhoan` DISABLE KEYS */;
INSERT INTO `taikhoan` VALUES (1,'967287418','admin@gmail.com','$2y$10$RtcPi5UB3fsTstkDA1XAhuGcgODDG4l2nQGF4PDyLvPtl9G7ldC9y','admin','e64705828373d05eb44699674802ea75ba4794412acf04993ddd37d26c33fe3b','2026-11-27 11:55:13','da44daffd058820602ccd056a5c78e99b961ce312c70e4480f812e0bdd75aec4','2026-12-27 10:55:13',NULL,NULL,'active','2026-11-27 10:55:13','2026-05-02 10:38:38'),(4,'934567890','checkin@gmail.com','$2y$10$RtcPi5UB3fsTstkDA1XAhuGcgODDG4l2nQGF4PDyLvPtl9G7ldC9y','checkin','7eb2c7e9e4fd7674e3b9c1d3f6e72228c468eecb085b4721a024df70cc42eed0',NULL,NULL,NULL,NULL,NULL,'active','2026-11-27 05:08:27','2026-05-02 10:38:38'),(5,'945678901','thungan@gmail.com','$2y$10$RtcPi5UB3fsTstkDA1XAhuGcgODDG4l2nQGF4PDyLvPtl9G7ldC9y','thungan','10ba9189e5078063efd6a88cec2f339408d6b3f7ef5f9667e71db2d4186a8297','2026-11-27 11:55:27','0ea8f27eb97676c7a629e85d55d1dedeb64419d9b0b8caa35259b12799382260','2026-12-27 10:55:27',NULL,NULL,'active','2026-11-27 10:55:27','2026-05-02 10:38:38'),(7,'363455205','vinhtatoo0917@gmail.com','$2y$10$RtcPi5UB3fsTstkDA1XAhuGcgODDG4l2nQGF4PDyLvPtl9G7ldC9y','BenhNhan','be4d7afcdfe5c9920a33db773dcf842e95cfbc7c3ae79c290d92dbc7eeb45885','2026-11-27 11:55:49','01ebf9d8fd2b0304ce7538be1d60582fc61d76a9ebb84e0b53a80df341e93016','2026-12-27 10:55:49',NULL,NULL,'active','2026-11-27 10:55:49','2026-05-06 07:41:26'),(10,'363455203','kieuvi15112005@gmail.com','$2y$10$RtcPi5UB3fsTstkDA1XAhuGcgODDG4l2nQGF4PDyLvPtl9G7ldC9y','bacsi',NULL,NULL,NULL,NULL,NULL,NULL,'active','2026-11-27 09:35:12','2026-05-09 16:19:09'),(11,'967287419','vinhtatoo0911@gmail.com','$2y$10$RtcPi5UB3fsTstkDA1XAhuGcgODDG4l2nQGF4PDyLvPtl9G7ldC9y','bacsi','13088821d15195b6772963456500b9c7cf0c3fd563b1b86f094a8779cb130e1e','2026-11-27 11:55:20','52035853f7dc21af4757a5def4b96c32046c771fea3a9791434be9e1aed78d78','2026-12-27 10:55:20',NULL,NULL,'active','2026-11-27 10:55:20','2026-05-19 17:09:17'),(12,'393653190','vinh123456@gmail.com','$2y$10$RtcPi5UB3fsTstkDA1XAhuGcgODDG4l2nQGF4PDyLvPtl9G7ldC9y','BenhNhan','c378e7bc78ddc4be4217bc308bad1ddaab2f83bae35aff3f5c326e8fb6662af7','2026-11-27 06:44:30','44eb8cbbf20c54c08550f5d709efe99567624bd0df2b30d9361ab7332e32f24d','2026-12-27 05:44:30',NULL,NULL,'active','2026-11-27 05:44:30','2026-05-20 10:49:29'),(13,'987654321','hoangvy@gmail.com','$2y$10$RtcPi5UB3fsTstkDA1XAhuGcgODDG4l2nQGF4PDyLvPtl9G7ldC9y','bacsi','4af478414b5005cf0960a86bb4c574b8930fdee2f9f19bf81f090f088f3db17c',NULL,NULL,NULL,NULL,NULL,'active','2026-05-24 02:11:18','2026-05-20 15:37:40'),(14,'123456789','dwadwad@gmail.com','$2y$10$RtcPi5UB3fsTstkDA1XAhuGcgODDG4l2nQGF4PDyLvPtl9G7ldC9y','BenhNhan',NULL,NULL,NULL,NULL,NULL,NULL,'active','2026-05-23 12:45:43','2026-05-22 13:41:35'),(15,'911223344','yta@gmail.com','$2y$10$QGhxbCKLBDYsH.T4LhKk7.H/AimcqUtmbL.96hnietcMsTM6FgL9a','yta','4eec7e6a4aace59b19224d09dc98af4bf3d63142bc7546217f96d1c04c419430','2026-11-27 11:55:26','a2d8154c8ef8a0b2e7b13970b373aa54bcd3e47f122fb281c0ff29ee16d57712','2026-12-27 10:55:26',NULL,NULL,'active','2026-11-27 10:55:26','2026-11-27 12:31:21'),(16,'922334455','duocsi@gmail.com','$2y$10$90re6zq7ggalSocVRlKm6OHr3DOAyJ9iy/QkLTicaY2lY0FsPIe9y','duocsi','3a2ea5e85fb59562da46124e7abaa05ad52e8a6e25ce741d44559c8a5fedcde2','2026-11-27 11:55:29','ae7d2d1d81f11fca7368ada70f3dc5a5bccfd14743b7fc1b26f6928054fcdd87','2026-12-27 10:55:29',NULL,NULL,'active','2026-11-27 10:55:29','2026-11-27 12:49:09'),(17,'933445566','ktvxn@gmail.com','$2y$10$hB8q1HzmpSW1BZJ3nt6Cr.2ze2XRWJqkKZlnFqPk2SdZfYuL.QJVu','ktv_xn','5e6971ed4303d6a98a8ec2b0fcbe81e1ad0da3fbf9da1976b7e36f9f0eba7d9b','2026-11-27 11:55:04','fbe1b54d3ca9ef22c7948773ad4a38d58749695e3b91ff96a593178717f2ce44','2026-12-27 10:55:04',NULL,NULL,'active','2026-11-27 10:55:04','2026-11-27 12:51:43'),(18,'944556677','ktvcdha@gmail.com','$2y$10$hB8q1HzmpSW1BZJ3nt6Cr.2ze2XRWJqkKZlnFqPk2SdZfYuL.QJVu','ktv_cdha','893888d869c8c3b042ce4255e1da3afb49ac6f7ee2258b0c6a4a4df75bd4e885','2026-11-27 06:52:32','5d25363f8e36b6b8b0b3b3fac31e3748a114272f81871c2d44fa999a0bd7b64f','2026-12-27 05:52:32',NULL,NULL,'active','2026-11-27 05:52:32','2026-11-27 12:51:43');
/*!40000 ALTER TABLE `taikhoan` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `teamphauthuat`
--

DROP TABLE IF EXISTS `teamphauthuat`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `teamphauthuat` (
  `MaPhauThuat` int NOT NULL,
  `MaBacSi` int NOT NULL,
  `VaiTro` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_vietnamese_ci DEFAULT NULL,
  PRIMARY KEY (`MaPhauThuat`,`MaBacSi`),
  CONSTRAINT `FK_Team_PhauThuat` FOREIGN KEY (`MaPhauThuat`) REFERENCES `phauthuat` (`MaPhauThuat`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_vietnamese_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `teamphauthuat`
--

LOCK TABLES `teamphauthuat` WRITE;
/*!40000 ALTER TABLE `teamphauthuat` DISABLE KEYS */;
/*!40000 ALTER TABLE `teamphauthuat` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `thanhtoan`
--

DROP TABLE IF EXISTS `thanhtoan`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `thanhtoan` (
  `MaThanhToan` int NOT NULL AUTO_INCREMENT,
  `MaHoaDon` int NOT NULL,
  `MaThuNgan` int DEFAULT NULL,
  `SoTien` decimal(18,2) NOT NULL,
  `PhuongThuc` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_vietnamese_ci DEFAULT NULL,
  `TrangThai` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_vietnamese_ci DEFAULT NULL,
  `loai_giao_dich` varchar(30) COLLATE utf8mb4_vietnamese_ci NOT NULL DEFAULT 'thanh_toan',
  `khoa_idempotency` varchar(64) COLLATE utf8mb4_vietnamese_ci DEFAULT NULL,
  `ThoiDiem` datetime DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`MaThanhToan`),
  UNIQUE KEY `thanhtoan_idempotency_unique` (`khoa_idempotency`),
  KEY `FK_ThanhToan_HoaDon` (`MaHoaDon`),
  CONSTRAINT `FK_ThanhToan_HoaDon` FOREIGN KEY (`MaHoaDon`) REFERENCES `hoadon` (`MaHoaDon`)
) ENGINE=InnoDB AUTO_INCREMENT=4 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_vietnamese_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `thanhtoan`
--

LOCK TABLES `thanhtoan` WRITE;
/*!40000 ALTER TABLE `thanhtoan` DISABLE KEYS */;
INSERT INTO `thanhtoan` VALUES (1,3,1,150000.00,'vnpay','completed','thanh_toan',NULL,'2026-05-24 01:56:24'),(2,5,NULL,150000.00,'vnpay','completed','thanh_toan',NULL,'2026-05-24 02:44:53'),(3,1,NULL,150000.00,'cash','completed','thanh_toan',NULL,'2026-05-24 03:18:58');
/*!40000 ALTER TABLE `thanhtoan` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `theodoinoitru`
--

DROP TABLE IF EXISTS `theodoinoitru`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `theodoinoitru` (
  `MaTheoDoi` int NOT NULL AUTO_INCREMENT,
  `MaNhapVien` int NOT NULL,
  `MaBacSi` int NOT NULL,
  `NgayGio` datetime DEFAULT CURRENT_TIMESTAMP,
  `TinhTrang` text CHARACTER SET utf8mb4 COLLATE utf8mb4_vietnamese_ci,
  `GhiChu` text CHARACTER SET utf8mb4 COLLATE utf8mb4_vietnamese_ci,
  PRIMARY KEY (`MaTheoDoi`),
  KEY `FK_TheoDoi_NhapVien` (`MaNhapVien`),
  CONSTRAINT `FK_TheoDoi_NhapVien` FOREIGN KEY (`MaNhapVien`) REFERENCES `nhapvien` (`MaNhapVien`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_vietnamese_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `theodoinoitru`
--

LOCK TABLES `theodoinoitru` WRITE;
/*!40000 ALTER TABLE `theodoinoitru` DISABLE KEYS */;
/*!40000 ALTER TABLE `theodoinoitru` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `thong_bao`
--

DROP TABLE IF EXISTS `thong_bao`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `thong_bao` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `ma_tai_khoan` int NOT NULL,
  `loai` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL,
  `tieu_de` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `noi_dung` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `kenh` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'app',
  `la_khan_cap` tinyint(1) NOT NULL DEFAULT '0',
  `trang_thai` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'da_gui',
  `da_doc_luc` datetime DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `thong_bao_ma_tai_khoan_index` (`ma_tai_khoan`),
  KEY `thong_bao_loai_index` (`loai`),
  KEY `thong_bao_trang_thai_index` (`trang_thai`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `thong_bao`
--

LOCK TABLES `thong_bao` WRITE;
/*!40000 ALTER TABLE `thong_bao` DISABLE KEYS */;
/*!40000 ALTER TABLE `thong_bao` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `thuoc`
--

DROP TABLE IF EXISTS `thuoc`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `thuoc` (
  `MaThuoc` int NOT NULL AUTO_INCREMENT,
  `TenThuoc` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_vietnamese_ci NOT NULL,
  `DonViTinh` varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_vietnamese_ci DEFAULT NULL,
  `HamLuong` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_vietnamese_ci DEFAULT NULL,
  `Gia` decimal(18,2) NOT NULL,
  `MoTa` text CHARACTER SET utf8mb4 COLLATE utf8mb4_vietnamese_ci,
  `TrangThai` varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_vietnamese_ci DEFAULT NULL,
  `SoLuongTon` int NOT NULL DEFAULT '0',
  `muc_canh_bao` int NOT NULL DEFAULT '20',
  PRIMARY KEY (`MaThuoc`)
) ENGINE=InnoDB AUTO_INCREMENT=115 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_vietnamese_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `thuoc`
--

LOCK TABLES `thuoc` WRITE;
/*!40000 ALTER TABLE `thuoc` DISABLE KEYS */;
INSERT INTO `thuoc` VALUES (1,'Paracetamol','Viên','500mg',2500.00,'Thuốc giảm đau hạ sốt','Kinh doanh',0,20),(5,'Paracetamol','Viên','500mg',1500.00,'Thuốc giảm đau hạ sốt','Còn hàng',0,20),(6,'Efferalgan','Viên sủi','500mg',4500.00,'Hạ sốt giảm đau','Còn hàng',0,20),(7,'Panadol Extra','Viên','500mg',3000.00,'Giảm đau cảm cúm','Còn hàng',0,20),(8,'Aspirin','Viên','81mg',1800.00,'Ngừa tim mạch','Còn hàng',0,20),(9,'Ibuprofen','Viên','400mg',3200.00,'Kháng viêm giảm đau','Còn hàng',0,20),(10,'Diclofenac','Viên','50mg',2800.00,'Giảm đau xương khớp','Còn hàng',0,20),(11,'Meloxicam','Viên','7.5mg',3500.00,'Kháng viêm','Còn hàng',0,20),(12,'Celecoxib','Viên','200mg',6500.00,'Điều trị viêm khớp','Còn hàng',0,20),(13,'Tramadol','Viên','50mg',5200.00,'Giảm đau thần kinh','Còn hàng',0,20),(14,'Morphine','Ống','10mg/ml',45000.00,'Giảm đau mạnh','Còn hàng',0,20),(15,'Amoxicillin','Viên','500mg',3500.00,'Kháng sinh nhiễm khuẩn','Còn hàng',0,20),(16,'Augmentin','Viên','625mg',12000.00,'Kháng sinh phổ rộng','Còn hàng',0,20),(17,'Azithromycin','Viên','500mg',9500.00,'Kháng sinh hô hấp','Còn hàng',0,20),(18,'Cefixime','Viên','200mg',8500.00,'Kháng sinh cephalosporin','Còn hàng',0,20),(19,'Cefuroxime','Viên','500mg',11000.00,'Điều trị nhiễm khuẩn','Còn hàng',0,20),(20,'Levofloxacin','Viên','500mg',12500.00,'Kháng sinh mạnh','Còn hàng',0,20),(21,'Ciprofloxacin','Viên','500mg',9200.00,'Điều trị nhiễm khuẩn tiết niệu','Còn hàng',0,20),(22,'Clarithromycin','Viên','500mg',13500.00,'Kháng sinh macrolid','Còn hàng',0,20),(23,'Metronidazole','Viên','250mg',2500.00,'Kháng khuẩn đường ruột','Còn hàng',0,20),(24,'Doxycycline','Viên','100mg',4200.00,'Điều trị nhiễm khuẩn','Còn hàng',0,20),(25,'Cetirizine','Viên','10mg',2200.00,'Chống dị ứng','Còn hàng',0,20),(26,'Loratadine','Viên','10mg',2500.00,'Điều trị viêm mũi dị ứng','Còn hàng',0,20),(27,'Clorpheniramin','Viên','4mg',1200.00,'Kháng histamin','Còn hàng',0,20),(28,'Fexofenadine','Viên','180mg',6500.00,'Điều trị dị ứng','Còn hàng',0,20),(29,'Prednisolone','Viên','5mg',3000.00,'Kháng viêm corticoid','Còn hàng',0,20),(30,'Dexamethasone','Ống','4mg/ml',6000.00,'Kháng viêm mạnh','Còn hàng',0,20),(31,'Hydrocortisone','Tuýp','1%',15000.00,'Kem chống viêm da','Còn hàng',0,20),(32,'Methylprednisolone','Viên','16mg',7200.00,'Điều trị dị ứng nặng','Còn hàng',0,20),(33,'Salbutamol','Ống hít','100mcg',85000.00,'Điều trị hen suyễn','Còn hàng',0,20),(34,'Ventolin','Ống hít','100mcg',92000.00,'Giãn phế quản','Còn hàng',0,20),(35,'Acetylcysteine','Gói','200mg',2500.00,'Tiêu đờm','Còn hàng',0,20),(36,'Bromhexine','Viên','8mg',1800.00,'Long đờm','Còn hàng',0,20),(37,'Terpin Codein','Viên','Codein 10mg',3200.00,'Giảm ho','Còn hàng',0,20),(38,'Tiffy','Viên','500mg',3500.00,'Thuốc cảm cúm','Còn hàng',0,20),(39,'Decolgen','Viên','500mg',3000.00,'Điều trị cảm lạnh','Còn hàng',0,20),(40,'Strepsils','Vỉ','24 viên',28000.00,'Ngậm đau họng','Còn hàng',0,20),(41,'Alpha Choay','Viên','4200IU',5200.00,'Chống phù nề','Còn hàng',0,20),(42,'Medrol','Viên','16mg',8000.00,'Kháng viêm','Còn hàng',0,20),(43,'Natri Clorid','Chai','500ml',12000.00,'Dung dịch truyền','Còn hàng',0,20),(44,'Glucose 5%','Chai','500ml',15000.00,'Dung dịch truyền','Còn hàng',0,20),(45,'Omeprazole','Viên','20mg',4000.00,'Điều trị đau dạ dày','Còn hàng',0,20),(46,'Esomeprazole','Viên','40mg',8500.00,'Điều trị trào ngược','Còn hàng',0,20),(47,'Pantoprazole','Viên','40mg',7500.00,'Điều trị viêm loét dạ dày','Còn hàng',0,20),(48,'Smecta','Gói','3g',3500.00,'Điều trị tiêu chảy','Còn hàng',0,20),(49,'Berberin','Viên','10mg',1200.00,'Rối loạn tiêu hóa','Còn hàng',0,20),(50,'Domperidone','Viên','10mg',2200.00,'Chống nôn','Còn hàng',0,20),(51,'Metoclopramide','Ống','10mg/2ml',4500.00,'Điều trị buồn nôn','Còn hàng',0,20),(52,'ORS','Gói','27.9g',2500.00,'Bù điện giải','Còn hàng',0,20),(53,'Loperamide','Viên','2mg',1800.00,'Cầm tiêu chảy','Còn hàng',0,20),(54,'Phosphalugel','Gói','20g',3200.00,'Trung hòa acid dạ dày','Còn hàng',0,20),(55,'Metformin','Viên','500mg',3200.00,'Điều trị tiểu đường','Còn hàng',0,20),(56,'Gliclazide','Viên','30mg',5000.00,'Điều trị đái tháo đường','Còn hàng',0,20),(57,'Insulin Mixtard','Lọ','100IU/ml',185000.00,'Tiêm insulin','Còn hàng',0,20),(58,'Losartan','Viên','50mg',4200.00,'Điều trị tăng huyết áp','Còn hàng',0,20),(59,'Amlodipine','Viên','5mg',3800.00,'Điều trị huyết áp','Còn hàng',0,20),(60,'Bisoprolol','Viên','5mg',4500.00,'Điều trị tim mạch','Còn hàng',0,20),(61,'Atorvastatin','Viên','20mg',6200.00,'Giảm cholesterol','Còn hàng',0,20),(62,'Rosuvastatin','Viên','10mg',9800.00,'Điều trị mỡ máu','Còn hàng',0,20),(63,'Clopidogrel','Viên','75mg',7500.00,'Ngừa đột quỵ','Còn hàng',0,20),(64,'Nitroglycerin','Viên','0.5mg',5200.00,'Điều trị đau thắt ngực','Còn hàng',0,20),(65,'Vitamin C','Viên','1000mg',2500.00,'Tăng đề kháng','Còn hàng',0,20),(66,'Vitamin B1','Viên','100mg',1200.00,'Bổ sung vitamin B1','Còn hàng',0,20),(67,'Vitamin B6','Viên','250mg',1500.00,'Bổ sung vitamin B6','Còn hàng',0,20),(68,'Vitamin B12','Ống','500mcg',5000.00,'Điều trị thiếu máu','Còn hàng',0,20),(69,'Vitamin E','Viên','400IU',3200.00,'Làm đẹp da','Còn hàng',0,20),(70,'Canxi Corbiere','Ống','10ml',7000.00,'Bổ sung canxi','Còn hàng',0,20),(71,'Ferrovit','Viên','Sắt + Acid folic',3200.00,'Bổ sung sắt','Còn hàng',0,20),(72,'Zinc','Viên','20mg',2200.00,'Bổ sung kẽm','Còn hàng',0,20),(73,'Magnesi B6','Viên','470mg',4500.00,'Bổ sung magie','Còn hàng',0,20),(74,'Omega 3','Viên','1000mg',8500.00,'Bổ sung dầu cá','Còn hàng',0,20),(75,'Diazepam','Viên','5mg',1800.00,'An thần','Còn hàng',0,20),(76,'Phenobarbital','Viên','100mg',2500.00,'Chống co giật','Còn hàng',0,20),(77,'Seduxen','Ống','10mg/2ml',5200.00,'An thần tiêm','Còn hàng',0,20),(78,'Haloperidol','Viên','1.5mg',3500.00,'Điều trị tâm thần','Còn hàng',0,20),(79,'Olanzapine','Viên','10mg',15000.00,'Điều trị rối loạn tâm thần','Còn hàng',0,20),(80,'Quetiapine','Viên','100mg',13500.00,'Thuốc an thần','Còn hàng',0,20),(81,'Carbamazepine','Viên','200mg',4500.00,'Chống động kinh','Còn hàng',0,20),(82,'Valproate','Viên','500mg',8500.00,'Điều trị động kinh','Còn hàng',0,20),(83,'Piracetam','Viên','800mg',3200.00,'Tăng tuần hoàn não','Còn hàng',0,20),(84,'Cinnarizine','Viên','25mg',2200.00,'Chống chóng mặt','Còn hàng',0,20),(85,'Betadine','Chai','10%',35000.00,'Sát khuẩn ngoài da','Còn hàng',0,20),(86,'Oxy già','Chai','3%',12000.00,'Sát trùng vết thương','Còn hàng',0,20),(87,'Cồn 70 độ','Chai','500ml',18000.00,'Sát khuẩn','Còn hàng',0,20),(88,'Povidine','Chai','10%',28000.00,'Dung dịch sát khuẩn','Còn hàng',0,20),(89,'Bông y tế','Gói','100g',15000.00,'Dùng trong y tế','Còn hàng',0,20),(90,'Gạc y tế','Hộp','50 miếng',25000.00,'Băng bó vết thương','Còn hàng',0,20),(91,'Thuốc đỏ','Chai','20ml',8000.00,'Sát trùng ngoài da','Còn hàng',0,20),(92,'Kem nghệ','Tuýp','20g',18000.00,'Hỗ trợ liền sẹo','Còn hàng',0,20),(93,'Silver Sulfadiazine','Tuýp','1%',42000.00,'Điều trị bỏng','Còn hàng',0,20),(94,'Mupirocin','Tuýp','2%',65000.00,'Kháng sinh ngoài da','Còn hàng',0,20),(95,'Eye Drops Natri Clorid','Lọ','10ml',18000.00,'Nước nhỏ mắt','Còn hàng',0,20),(96,'Tobradex','Lọ','5ml',85000.00,'Thuốc nhỏ mắt kháng sinh','Còn hàng',0,20),(97,'Refresh Tears','Lọ','15ml',95000.00,'Nước mắt nhân tạo','Còn hàng',0,20),(98,'Ofloxacin Eye Drops','Lọ','5ml',65000.00,'Kháng sinh nhỏ mắt','Còn hàng',0,20),(99,'Ear Drops Otipax','Lọ','16g',78000.00,'Thuốc nhỏ tai','Còn hàng',0,20),(100,'Naphazoline','Lọ','15ml',22000.00,'Thuốc nhỏ mũi','Còn hàng',0,20),(101,'Xisat','Lọ','75ml',45000.00,'Xịt mũi','Còn hàng',0,20),(102,'Oracortia','Tuýp','5g',32000.00,'Điều trị nhiệt miệng','Còn hàng',0,20),(103,'Kamistad','Tuýp','10g',55000.00,'Gel giảm đau răng miệng','Còn hàng',0,20),(104,'Daktarin Oral Gel','Tuýp','10g',68000.00,'Điều trị nấm miệng','Còn hàng',0,20),(105,'Fluconazole','Viên','150mg',8500.00,'Điều trị nấm','Còn hàng',0,20),(106,'Ketoconazole','Tuýp','2%',32000.00,'Kem trị nấm','Còn hàng',0,20),(107,'Itraconazole','Viên','100mg',15000.00,'Kháng nấm','Còn hàng',0,20),(108,'Acyclovir','Viên','400mg',7500.00,'Điều trị herpes','Còn hàng',0,20),(109,'Tamiflu','Viên','75mg',45000.00,'Điều trị cúm','Còn hàng',0,20),(110,'Oseltamivir','Viên','75mg',42000.00,'Kháng virus cúm','Còn hàng',0,20),(111,'Albendazole','Viên','400mg',5000.00,'Tẩy giun','Còn hàng',0,20),(112,'Mebendazole','Viên','500mg',4500.00,'Điều trị giun sán','Còn hàng',0,20),(113,'Praziquantel','Viên','600mg',18000.00,'Điều trị sán','Còn hàng',0,20),(114,'Artesunate','Viên','50mg',22000.00,'Điều trị sốt rét','Còn hàng',0,20);
/*!40000 ALTER TABLE `thuoc` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `vnpay_transactions`
--

DROP TABLE IF EXISTS `vnpay_transactions`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `vnpay_transactions` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `MaHoaDon` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `vnp_TxnRef` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `SoTien` decimal(12,2) NOT NULL,
  `TrangThai` enum('pending','completed','failed') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'pending',
  `vnp_ResponseCode` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `vnp_TransactionNo` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `vnpay_transactions`
--

LOCK TABLES `vnpay_transactions` WRITE;
/*!40000 ALTER TABLE `vnpay_transactions` DISABLE KEYS */;
/*!40000 ALTER TABLE `vnpay_transactions` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `xuat_kho_thuoc`
--

DROP TABLE IF EXISTS `xuat_kho_thuoc`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `xuat_kho_thuoc` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `MaDonThuoc` int NOT NULL,
  `MaThuoc` int NOT NULL,
  `lo_thuoc_id` bigint unsigned NOT NULL,
  `so_luong` int NOT NULL,
  `nguoi_xuat` int DEFAULT NULL,
  `ngay_xuat` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `xuat_kho_thuoc_madonthuoc_index` (`MaDonThuoc`),
  KEY `xuat_kho_thuoc_mathuoc_index` (`MaThuoc`),
  KEY `xuat_kho_thuoc_lo_thuoc_id_index` (`lo_thuoc_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `xuat_kho_thuoc`
--

LOCK TABLES `xuat_kho_thuoc` WRITE;
/*!40000 ALTER TABLE `xuat_kho_thuoc` DISABLE KEYS */;
/*!40000 ALTER TABLE `xuat_kho_thuoc` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `xuatvien`
--

DROP TABLE IF EXISTS `xuatvien`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `xuatvien` (
  `MaXuatVien` int NOT NULL AUTO_INCREMENT,
  `MaNhapVien` int NOT NULL,
  `NgayXuatVien` datetime DEFAULT CURRENT_TIMESTAMP,
  `TinhTrangRaVien` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_vietnamese_ci DEFAULT NULL,
  `LoiCanDan` text CHARACTER SET utf8mb4 COLLATE utf8mb4_vietnamese_ci,
  `MaBacSiChoRaVien` int NOT NULL,
  `kieu_xuat_vien` varchar(30) COLLATE utf8mb4_vietnamese_ci NOT NULL DEFAULT 'khoi_phuc',
  PRIMARY KEY (`MaXuatVien`),
  KEY `FK_XV_NhapVien` (`MaNhapVien`),
  KEY `FK_XV_BacSi` (`MaBacSiChoRaVien`),
  CONSTRAINT `FK_XV_BacSi` FOREIGN KEY (`MaBacSiChoRaVien`) REFERENCES `bacsi` (`MaBacSi`),
  CONSTRAINT `FK_XV_NhapVien` FOREIGN KEY (`MaNhapVien`) REFERENCES `nhapvien` (`MaNhapVien`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_vietnamese_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `xuatvien`
--

LOCK TABLES `xuatvien` WRITE;
/*!40000 ALTER TABLE `xuatvien` DISABLE KEYS */;
/*!40000 ALTER TABLE `xuatvien` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `y_lenh`
--

DROP TABLE IF EXISTS `y_lenh`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `y_lenh` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `MaNhapVien` int NOT NULL,
  `MaBacSi` int DEFAULT NULL,
  `loai_y_lenh` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL,
  `noi_dung` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `muc_uu_tien` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'thuong',
  `trang_thai` varchar(30) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'chua_thuc_hien',
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `y_lenh_manhapvien_index` (`MaNhapVien`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `y_lenh`
--

LOCK TABLES `y_lenh` WRITE;
/*!40000 ALTER TABLE `y_lenh` DISABLE KEYS */;
/*!40000 ALTER TABLE `y_lenh` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Dumping routines for database 'phongkham'
--
/*!40103 SET TIME_ZONE=@OLD_TIME_ZONE */;

/*!40101 SET SQL_MODE=@OLD_SQL_MODE */;
/*!40014 SET FOREIGN_KEY_CHECKS=@OLD_FOREIGN_KEY_CHECKS */;
/*!40014 SET UNIQUE_CHECKS=@OLD_UNIQUE_CHECKS */;
/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
/*!40111 SET SQL_NOTES=@OLD_SQL_NOTES */;

-- Dump completed on 2026-11-27 19:51:00
