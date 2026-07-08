import 'package:http/http.dart' as http;
import 'dart:convert';
import 'dart:io';
import 'dart:typed_data';
import 'package:flutter/foundation.dart' show kIsWeb;

class ApiService {
  /// Debug: cek user dari token saat ini (endpoint auth:sanctum)
  /// POST /api/debug/rating-user
  static Future<Map<String, dynamic>> debugRatingUser() async {
    final response = await http.post(
      Uri.parse('$baseUrl/debug/rating-user'),
      headers: {
        'Content-Type': 'application/json',
        if (authToken != null) 'Authorization': 'Bearer $authToken',
      },
      body: jsonEncode(const {}),
    );

    if (response.statusCode == 200) {
      return jsonDecode(response.body);
    }

    throw Exception(
      'Failed to debug rating user: ${response.statusCode}. Body: ${response.body}',
    );
  }

  // baseUrl untuk API dan juga untuk membangun URL storage gambar
  // Disesuaikan supaya mengikuti akses yang sukses di browser:
  // http://127.0.0.1:8000/storage/...
  // Untuk Android emulator, 'localhost' merujuk ke emulator itu sendiri,
  // sehingga harus pakai '10.0.2.2' untuk mengakses host machine.
  static final String baseUrl = _resolveBaseUrl();

  static String _resolveBaseUrl() {
    if (kIsWeb) {
      // Flutter Web: selalu pakai localhost (browser jalan di host)
      return 'http://localhost:8000/api';
    }

    // Mobile (Android / iOS)
    // ignore: avoid_dynamic_calls
    if (Platform.isAndroid) {
      return 'http://10.0.2.2:8000/api';
    }

    // iOS simulator, desktop, dll – localhost sudah benar
    return 'http://localhost:8000/api';
  }

  static String _apiHost() {
    // baseUrl bentuknya: {host}/api
    return baseUrl.replaceAll('/api', '');
  }

  static String buildImageUrl(String storageRelativePath) {
    // storageRelativePath contoh:
    // - foto-bukti-kebersihan/namafile.jpg

    // Semua platform (Web, Android, iOS) menggunakan endpoint API
    // `/api/storage-image/...` agar tidak bergantung pada symlink storage
    // dan tetap kompatibel dengan CORS serta emulator.
    return '${_apiHost()}/api/storage-image/$storageRelativePath';
  }

  /// Fetch image as bytes from the storage-image endpoint.
  /// This avoids using Image.network() which makes concurrent requests
  /// that can fail when php artisan serve is running with a single worker.
  /// By fetching via http.get(), we control the request and ensure it
  /// happens sequentially after the API data load.
  static Future<Uint8List> fetchImageBytes(String storageRelativePath) async {
    final url = buildImageUrl(storageRelativePath);
    final response = await http.get(
      Uri.parse(url),
      headers: {if (authToken != null) 'Authorization': 'Bearer $authToken'},
    );
    if (response.statusCode == 200) {
      return response.bodyBytes;
    }
    throw Exception('Failed to load image: ${response.statusCode}');
  }

  static String? authToken;

  static void setToken(String token) {
    authToken = token;
  }

  /// Fungsi Login
  static Future<Map<String, dynamic>> login(
    String email,
    String password,
  ) async {
    try {
      final response = await http.post(
        Uri.parse('$baseUrl/login'),
        headers: {'Content-Type': 'application/json'},
        body: jsonEncode({'email': email, 'password': password}),
      );

      if (response.statusCode == 200) {
        final jsonData = jsonDecode(response.body);
        setToken(jsonData['data']['token']);
        return jsonData;
      } else {
        throw Exception('Email atau password salah');
      }
    } catch (e) {
      throw Exception('Gagal login: $e');
    }
  }

  /// Khusus Petugas: Get list of tasks
  static Future<List<dynamic>> fetchTasks() async {
    try {
      final response = await http.get(
        Uri.parse('$baseUrl/tugas-kebersihan'),
        headers: {
          'Content-Type': 'application/json',
          if (authToken != null) 'Authorization': 'Bearer $authToken',
        },
      );
      if (response.statusCode == 200) {
        return jsonDecode(response.body)['data'] ?? [];
      } else {
        throw Exception('Failed to load tasks');
      }
    } catch (e) {
      throw Exception('Error fetching tasks: $e');
    }
  }

  /// TAMBAHAN: Fetch detail tugas spesifik (untuk memuat foto kembali)
  static Future<Map<String, dynamic>> fetchTaskDetail(int taskId) async {
    try {
      final response = await http.get(
        Uri.parse('$baseUrl/tugas-kebersihan/$taskId'),
        headers: {
          'Content-Type': 'application/json',
          if (authToken != null) 'Authorization': 'Bearer $authToken',
        },
      );
      if (response.statusCode == 200) {
        return jsonDecode(response.body)['data'];
      } else {
        throw Exception('Gagal memuat detail tugas');
      }
    } catch (e) {
      throw Exception('Error fetching task detail: $e');
    }
  }

  /// Khusus Mahasiswa: Get list of rooms
  static Future<List<dynamic>> fetchRuangKelas() async {
    try {
      final response = await http.get(
        Uri.parse('$baseUrl/ruang-kelas'),
        headers: {
          'Content-Type': 'application/json',
          if (authToken != null) 'Authorization': 'Bearer $authToken',
        },
      );
      if (response.statusCode == 200) {
        return jsonDecode(response.body)['data'] ?? [];
      } else {
        throw Exception('Gagal memuat daftar ruangan');
      }
    } catch (e) {
      throw Exception('Error fetching rooms: $e');
    }
  }

  /// Khusus Mahasiswa: Get detail of a specific room
  static Future<Map<String, dynamic>> fetchDetailRuangan(int ruangId) async {
    try {
      final response = await http.get(
        Uri.parse('$baseUrl/ruang-kelas/$ruangId/detail'),
        headers: {
          'Content-Type': 'application/json',
          if (authToken != null) 'Authorization': 'Bearer $authToken',
        },
      );
      if (response.statusCode == 200) {
        return jsonDecode(response.body)['data'];
      } else {
        throw Exception('Gagal memuat detail ruangan');
      }
    } catch (e) {
      throw Exception('Error fetching detail: $e');
    }
  }

  /// Submit task completion (Universal untuk Mobile & Web)

  static Future<Map<String, dynamic>> submitDosenRating({
    required int jadwalTugasId,
    required int rating,
  }) async {
    try {
      final response = await http.post(
        Uri.parse('$baseUrl/penilaian/dosen'),
        headers: {
          'Content-Type': 'application/json',
          if (authToken != null) 'Authorization': 'Bearer $authToken',
        },
        body: jsonEncode({'jadwal_tugas_id': jadwalTugasId, 'rating': rating}),
      );

      if (response.statusCode == 200) {
        return jsonDecode(response.body);
      }

      // Supaya error Laravel (validasi/exception) ikut tampil ke Flutter
      final rawBody = response.body;
      throw Exception(
        'Failed to submit rating: ${response.statusCode}. Body: $rawBody',
      );
    } catch (e) {
      throw Exception('Error submitting rating: $e');
    }
  }

  static Future<Map<String, dynamic>> submitTaskCompletion(
    int jadwalTugasId,
    dynamic imageSource,
    String fileName,
  ) async {
    try {
      final request = http.MultipartRequest(
        'POST',
        Uri.parse('$baseUrl/tugas-kebersihan/update-status'),
      );

      request.headers.addAll({
        if (authToken != null) 'Authorization': 'Bearer $authToken',
      });

      request.fields['jadwal_tugas_id'] = jadwalTugasId.toString();

      final List<int> imageBytes = (imageSource is String)
          ? await File(imageSource).readAsBytes()
          : imageSource as List<int>;

      request.files.add(
        http.MultipartFile.fromBytes(
          'foto_bukti',
          imageBytes,
          filename: fileName,
        ),
      );

      final response = await http.Response.fromStream(await request.send());

      if (response.statusCode == 200) {
        return jsonDecode(response.body);
      } else {
        throw Exception('Failed to submit task: ${response.statusCode}');
      }
    } catch (e) {
      throw Exception('Error submitting task: $e');
    }
  }

  static Future<Map<String, dynamic>> fetchUserProfile() async {
    try {
      final response = await http.get(
        Uri.parse('$baseUrl/user'),
        headers: {
          'Content-Type': 'application/json',
          if (authToken != null) 'Authorization': 'Bearer $authToken',
        },
      );
      if (response.statusCode == 200) {
        return jsonDecode(response.body);
      } else {
        throw Exception('Gagal memuat profil user: ${response.statusCode}');
      }
    } catch (e) {
      throw Exception('Error fetching user profile: $e');
    }
  }

  static Future<Uint8List> exportTugasExcel() async {
    try {
      final response = await http.get(
        Uri.parse('$baseUrl/tugas-kebersihan/export/excel'),
        headers: {
          'Content-Type': 'application/json',
          if (authToken != null) 'Authorization': 'Bearer $authToken',
        },
      );
      if (response.statusCode == 200) {
        return response.bodyBytes;
      } else {
        throw Exception('Gagal mengekspor data: ${response.statusCode}');
      }
    } catch (e) {
      throw Exception('Error exporting excel: $e');
    }
  }

  static Future<Map<String, dynamic>> changePassword({
    required String oldPassword,
    required String newPassword,
    required String confirmPassword,
  }) async {
    try {
      final response = await http.post(
        Uri.parse('$baseUrl/change-password'),
        headers: {
          'Content-Type': 'application/json',
          if (authToken != null) 'Authorization': 'Bearer $authToken',
        },
        body: jsonEncode({
          'old_password': oldPassword,
          'new_password': newPassword,
          'new_password_confirmation': confirmPassword,
        }),
      );

      final body = jsonDecode(response.body);
      if (response.statusCode == 200) {
        return body;
      } else {
        throw Exception(body['message'] ?? 'Gagal mengubah password');
      }
    } catch (e) {
      throw Exception(e.toString().replaceAll('Exception: ', ''));
    }
  }
}
