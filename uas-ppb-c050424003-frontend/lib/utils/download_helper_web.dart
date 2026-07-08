import 'dart:html' as html;
import 'dart:typed_data';

/// Implement download for Web using dart:html Blob and anchor elements.
Future<void> downloadFile(Uint8List bytes, String filename) async {
  final blob = html.Blob([bytes], 'text/csv');
  final url = html.Url.createObjectUrlFromBlob(blob);
  final anchor = html.AnchorElement(href: url)
    ..setAttribute("download", filename)
    ..click();
  html.Url.revokeObjectUrl(url);
}
