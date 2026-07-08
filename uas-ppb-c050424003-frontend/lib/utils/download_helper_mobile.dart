import 'dart:io';
import 'dart:typed_data';
import 'package:path_provider/path_provider.dart';
import 'package:share_plus/share_plus.dart';

/// Implement download/sharing for Mobile (Android/iOS) using path_provider and share_plus.
Future<void> downloadFile(Uint8List bytes, String filename) async {
  final tempDir = await getTemporaryDirectory();
  final file = File('${tempDir.path}/$filename');
  await file.writeAsBytes(bytes);

  // Use share_plus to let the user save or send the CSV file
  await Share.shareXFiles(
    [XFile(file.path)],
    text: 'Rekapitulasi Jadwal Tugas Kebersihan',
  );
}
