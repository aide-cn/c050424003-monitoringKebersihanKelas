import 'dart:typed_data';

/// Platform-independent helper function for downloading files.
Future<void> downloadFile(Uint8List bytes, String filename) async {
  throw UnsupportedError('Cannot download file without platform implementation');
}
