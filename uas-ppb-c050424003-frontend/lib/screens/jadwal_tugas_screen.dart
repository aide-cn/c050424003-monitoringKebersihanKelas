import 'package:flutter/material.dart';
import 'package:intl/intl.dart';
import '../services/api_service.dart';
import 'detail_ruangan_screen.dart';
import 'login_screen.dart';

class JadwalTugasScreen extends StatefulWidget {
  const JadwalTugasScreen({super.key});

  @override
  State<JadwalTugasScreen> createState() => _JadwalTugasScreenState();
}

class _JadwalTugasScreenState extends State<JadwalTugasScreen> {
  late Future<List<dynamic>> _tasksFuture;
  String _filterStatus = 'semua'; // 'semua', 'belum', 'selesai'

  @override
  void initState() {
    super.initState();
    _refreshTasks();
  }

  void _refreshTasks() {
    setState(() {
      _tasksFuture = ApiService.fetchTasks();
    });
  }

  String _formatDate(String dateStr) {
    try {
      final date = DateTime.parse(dateStr);
      final now = DateTime.now();
      final diff = date
          .difference(DateTime(now.year, now.month, now.day))
          .inDays;
      if (diff == 0) return 'Hari ini';
      if (diff == 1) return 'Besok';
      if (diff == -1) return 'Kemarin';
      return DateFormat('dd MMM yyyy', 'id_ID').format(date);
    } catch (e) {
      return dateStr.length >= 10 ? dateStr.substring(0, 10) : dateStr;
    }
  }





  @override
  Widget build(BuildContext context) {
    const primaryColor = Color(0xFFD97706); // Modern Amber Orange

    return Scaffold(
      backgroundColor: const Color(0xFFF8FAFC),
      body: RefreshIndicator(
        onRefresh: () async => _refreshTasks(),
        color: primaryColor,
        child: CustomScrollView(
          physics: const AlwaysScrollableScrollPhysics(),
          slivers: [
            // App Bar
            SliverAppBar(
              expandedHeight: 180,
              pinned: true,
              floating: false,
              backgroundColor: Colors.white,
              surfaceTintColor: Colors.white,
              elevation: 0,
              bottom: PreferredSize(
                preferredSize: const Size.fromHeight(1),
                child: Container(
                  color: const Color(0xFFE2E8F0),
                  height: 1,
                ),
              ),
              automaticallyImplyLeading: false,

              flexibleSpace: FlexibleSpaceBar(
                background: Container(
                  color: Colors.white,
                  child: SafeArea(
                    child: Padding(
                      padding: const EdgeInsets.fromLTRB(20, 40, 20, 16),
                      child: Column(
                        crossAxisAlignment: CrossAxisAlignment.start,
                        mainAxisAlignment: MainAxisAlignment.end,
                        children: [
                          Container(
                            padding: const EdgeInsets.symmetric(
                              horizontal: 10,
                              vertical: 4,
                            ),
                            decoration: BoxDecoration(
                              color: const Color(0xFFFEF3C7), // Amber-light
                              borderRadius: BorderRadius.circular(20),
                            ),
                            child: const Text(
                              '🐾 Petugas Kebersihan',
                              style: TextStyle(
                                color: primaryColor,
                                fontSize: 11,
                                fontWeight: FontWeight.w600,
                              ),
                            ),
                          ),
                          const SizedBox(height: 8),
                          const Text(
                            'Jadwal Tugas Hari Ini',
                            style: TextStyle(
                              color: Color(0xFF0F172A),
                              fontSize: 22,
                              fontWeight: FontWeight.w800,
                              letterSpacing: -0.5,
                            ),
                          ),
                          const SizedBox(height: 2),
                          const Text(
                            'Kelola tugas kebersihan ruangan Anda',
                            style: TextStyle(
                              color: Color(0xFF64748B),
                              fontSize: 13,
                            ),
                          ),
                        ],
                      ),
                    ),
                  ),
                ),
              ),
            ),

            // Stats Cards
            SliverToBoxAdapter(
              child: Padding(
                padding: const EdgeInsets.fromLTRB(16, 16, 16, 8),
                child: FutureBuilder<List<dynamic>>(
                  future: _tasksFuture,
                  builder: (context, snapshot) {
                    final tasks = snapshot.data ?? [];
                    final total = tasks.length;
                    final completed = tasks
                        .where(
                          (t) => (t['status'] ?? '') == 'sudah dibersihkan',
                        )
                        .length;
                    final pending = total - completed;

                    return Row(
                      children: [
                        _buildStatCard(
                          'Total',
                          total,
                          Icons.assignment_outlined,
                          const Color(0xFF4F46E5), // Indigo
                        ),
                        const SizedBox(width: 12),
                        _buildStatCard(
                          'Selesai',
                          completed,
                          Icons.check_circle_outline_rounded,
                          const Color(0xFF059669), // Emerald
                        ),
                        const SizedBox(width: 12),
                        _buildStatCard(
                          'Pending',
                          pending,
                          Icons.pending_actions_rounded,
                          primaryColor, // Amber
                        ),
                      ],
                    );
                  },
                ),
              ),
            ),

            // Filter Chips
            SliverToBoxAdapter(
              child: Padding(
                padding: const EdgeInsets.symmetric(
                  horizontal: 16,
                  vertical: 8,
                ),
                child: Row(
                  children: [
                    _buildFilterChip('Semua', 'semua', primaryColor),
                    const SizedBox(width: 8),
                    _buildFilterChip('Belum', 'belum', primaryColor),
                    const SizedBox(width: 8),
                    _buildFilterChip('Selesai', 'selesai', primaryColor),
                  ],
                ),
              ),
            ),

            // Task List
            SliverFillRemaining(
              child: FutureBuilder<List<dynamic>>(
                future: _tasksFuture,
                builder: (context, snapshot) {
                  if (snapshot.connectionState == ConnectionState.waiting) {
                    return const Center(
                      child: Padding(
                        padding: EdgeInsets.all(40),
                        child: CircularProgressIndicator(
                          color: primaryColor,
                        ),
                      ),
                    );
                  }

                  if (snapshot.hasError) {
                    return Center(
                      child: Padding(
                        padding: const EdgeInsets.all(40),
                        child: Column(
                          mainAxisAlignment: MainAxisAlignment.center,
                          children: [
                            Icon(
                              Icons.error_outline_rounded,
                              size: 48,
                              color: Colors.red[400],
                            ),
                            const SizedBox(height: 16),
                            const Text(
                              'Terjadi Kesalahan',
                              style: TextStyle(
                                fontSize: 16,
                                fontWeight: FontWeight.bold,
                                color: Color(0xFF0F172A),
                              ),
                            ),
                            const SizedBox(height: 6),
                            Text(
                              '${snapshot.error}',
                              textAlign: TextAlign.center,
                              style: const TextStyle(
                                color: Color(0xFF64748B),
                                fontSize: 13,
                              ),
                            ),
                            const SizedBox(height: 16),
                            SizedBox(
                              height: 40,
                              child: ElevatedButton.icon(
                                onPressed: _refreshTasks,
                                icon: const Icon(Icons.refresh_rounded, size: 16),
                                label: const Text('Coba Lagi', style: TextStyle(fontSize: 13)),
                                style: ElevatedButton.styleFrom(
                                  backgroundColor: primaryColor,
                                  foregroundColor: Colors.white,
                                  elevation: 0,
                                  shape: RoundedRectangleBorder(
                                    borderRadius: BorderRadius.circular(8),
                                  ),
                                ),
                              ),
                            ),
                          ],
                        ),
                      ),
                    );
                  }

                  final allTasks = snapshot.data ?? [];
                  final tasks = allTasks.where((t) {
                    final status = t['status'] ?? 'belum dibersihkan';
                    if (_filterStatus == 'selesai') {
                      return status == 'sudah dibersihkan';
                    }
                    if (_filterStatus == 'belum') {
                      return status != 'sudah dibersihkan';
                    }
                    return true;
                  }).toList();

                  if (tasks.isEmpty) {
                    return Center(
                      child: Padding(
                        padding: const EdgeInsets.all(40),
                        child: Column(
                          mainAxisAlignment: MainAxisAlignment.center,
                          children: [
                            Container(
                              width: 80,
                              height: 80,
                              decoration: const BoxDecoration(
                                color: Color(0xFFEEF2F6),
                                shape: BoxShape.circle,
                              ),
                              child: Icon(
                                _filterStatus == 'selesai'
                                    ? Icons.celebration_rounded
                                    : _filterStatus == 'belum'
                                    ? Icons.check_circle_outline_rounded
                                    : Icons.inbox_rounded,
                                size: 36,
                                color: primaryColor,
                              ),
                            ),
                            const SizedBox(height: 20),
                            Text(
                              _filterStatus == 'selesai'
                                  ? 'Belum Ada Tugas Selesai'
                                  : _filterStatus == 'belum'
                                  ? 'Semua Tugas Selesai! 🎉'
                                  : 'Tidak Ada Tugas',
                              style: const TextStyle(
                                fontSize: 16,
                                fontWeight: FontWeight.bold,
                                color: Color(0xFF0F172A),
                              ),
                            ),
                            const SizedBox(height: 6),
                            Text(
                              _filterStatus == 'selesai'
                                  ? 'Tugas yang sudah selesai akan muncul di sini'
                                  : _filterStatus == 'belum'
                                  ? 'Semua tugas sudah dikerjakan hari ini'
                                  : 'Tidak ada jadwal tugas untuk saat ini',
                              textAlign: TextAlign.center,
                              style: const TextStyle(
                                color: Color(0xFF64748B),
                                fontSize: 13,
                              ),
                            ),
                          ],
                        ),
                      ),
                    );
                  }

                  return ListView.builder(
                    padding: const EdgeInsets.fromLTRB(16, 8, 16, 24),
                    itemCount: tasks.length,
                    itemBuilder: (context, index) {
                      final t = tasks[index];
                      final ruangData = t['ruang_kelas'];
                      final namaRuangan = ruangData != null
                          ? ruangData['nama_ruangan']
                          : (t['nama_ruangan'] ?? 'Ruangan');
                      final gedung = ruangData != null
                          ? ruangData['gedung']
                          : (t['gedung'] ?? '-');
                      final tanggal = t['tanggal_tugas'] ?? t['tanggal'] ?? '-';
                      final status = t['status'] ?? 'belum dibersihkan';
                      final isCompleted = status == 'sudah dibersihkan';

                      return Padding(
                        padding: const EdgeInsets.only(bottom: 12),
                        child: Container(
                          decoration: BoxDecoration(
                            color: Colors.white,
                            borderRadius: BorderRadius.circular(16),
                            border: Border.all(
                              color: isCompleted
                                  ? const Color(0xFFD1FAE5)
                                  : const Color(0xFFFEF3C7),
                            ),
                          ),
                          child: InkWell(
                            borderRadius: BorderRadius.circular(16),
                            onTap: () {
                              Navigator.of(context).push(
                                MaterialPageRoute(
                                  builder: (context) => DetailRuanganScreen(
                                    taskId: t['id'],
                                    roomName: namaRuangan,
                                    building: gedung,
                                    date: tanggal,
                                    onTaskCompleted: _refreshTasks,
                                  ),
                                ),
                              );
                            },
                            child: Padding(
                              padding: const EdgeInsets.all(16),
                              child: Row(
                                children: [
                                  // Left indicator pill
                                  Container(
                                    width: 4,
                                    height: 48,
                                    decoration: BoxDecoration(
                                      color: isCompleted
                                          ? const Color(0xFF059669)
                                          : primaryColor,
                                      borderRadius: BorderRadius.circular(2),
                                    ),
                                  ),
                                  const SizedBox(width: 12),
                                  // Icon
                                  Container(
                                    width: 44,
                                    height: 44,
                                    decoration: BoxDecoration(
                                      color: (isCompleted
                                              ? const Color(0xFF059669)
                                              : primaryColor)
                                          .withValues(alpha: 0.08),
                                      borderRadius: BorderRadius.circular(10),
                                    ),
                                    child: Icon(
                                      isCompleted
                                          ? Icons.cleaning_services_outlined
                                          : Icons.construction_outlined,
                                      color: isCompleted
                                          ? const Color(0xFF059669)
                                          : primaryColor,
                                      size: 20,
                                    ),
                                  ),
                                  const SizedBox(width: 12),
                                  // Info
                                  Expanded(
                                    child: Column(
                                      crossAxisAlignment:
                                          CrossAxisAlignment.start,
                                      children: [
                                        Row(
                                          children: [
                                            Expanded(
                                              child: Text(
                                                namaRuangan,
                                                style: const TextStyle(
                                                  fontWeight: FontWeight.bold,
                                                  fontSize: 14,
                                                  color: Color(0xFF0F172A),
                                                ),
                                              ),
                                            ),
                                            Container(
                                              padding:
                                                  const EdgeInsets.symmetric(
                                                horizontal: 8,
                                                vertical: 3,
                                              ),
                                              decoration: BoxDecoration(
                                                color: isCompleted
                                                    ? const Color(0xFFD1FAE5)
                                                    : const Color(0xFFFEF3C7),
                                                borderRadius:
                                                    BorderRadius.circular(20),
                                              ),
                                              child: Row(
                                                mainAxisSize:
                                                    MainAxisSize.min,
                                                children: [
                                                  Icon(
                                                    isCompleted
                                                        ? Icons.check_circle_rounded
                                                        : Icons.access_time_rounded,
                                                    size: 11,
                                                    color: isCompleted
                                                        ? const Color(0xFF065F46)
                                                        : const Color(0xFF92400E),
                                                  ),
                                                  const SizedBox(width: 3),
                                                  Text(
                                                    isCompleted
                                                        ? 'Selesai'
                                                        : 'Belum',
                                                    style: TextStyle(
                                                      color: isCompleted
                                                          ? const Color(0xFF065F46)
                                                          : const Color(0xFF92400E),
                                                      fontWeight:
                                                          FontWeight.bold,
                                                      fontSize: 10,
                                                    ),
                                                  ),
                                                ],
                                              ),
                                            ),
                                          ],
                                        ),
                                        const SizedBox(height: 6),
                                        Row(
                                          children: [
                                            const Icon(
                                              Icons.apartment_rounded,
                                              size: 12,
                                              color: Color(0xFF94A3B8),
                                            ),
                                            const SizedBox(width: 3),
                                            Text(
                                              gedung,
                                              style: const TextStyle(
                                                color: Color(0xFF64748B),
                                                fontSize: 12,
                                              ),
                                            ),
                                            const SizedBox(width: 12),
                                            const Icon(
                                              Icons.calendar_today_outlined,
                                              size: 12,
                                              color: Color(0xFF94A3B8),
                                            ),
                                            const SizedBox(width: 3),
                                            Text(
                                              _formatDate(tanggal),
                                              style: const TextStyle(
                                                color: Color(0xFF64748B),
                                                fontSize: 12,
                                              ),
                                            ),
                                          ],
                                        ),
                                      ],
                                    ),
                                  ),
                                  const Icon(
                                    Icons.chevron_right_rounded,
                                    color: Color(0xFFCBD5E1),
                                    size: 20,
                                  ),
                                ],
                              ),
                            ),
                          ),
                        ),
                      );
                    },
                  );
                },
              ),
            ),
          ],
        ),
      ),
    );
  }

  Widget _buildStatCard(String label, int value, IconData icon, Color color) {
    return Expanded(
      child: Container(
        padding: const EdgeInsets.symmetric(horizontal: 12, vertical: 12),
        decoration: BoxDecoration(
          color: Colors.white,
          borderRadius: BorderRadius.circular(16),
          border: Border.all(color: const Color(0xFFE2E8F0)),
        ),
        child: Row(
          children: [
            Container(
              width: 32,
              height: 32,
              decoration: BoxDecoration(
                color: color.withValues(alpha: 0.08),
                shape: BoxShape.circle,
              ),
              child: Icon(icon, color: color, size: 16),
            ),
            const SizedBox(width: 8),
            Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              mainAxisSize: MainAxisSize.min,
              children: [
                Text(
                  '$value',
                  style: TextStyle(
                    fontSize: 15,
                    fontWeight: FontWeight.w800,
                    color: color,
                  ),
                ),
                Text(
                  label,
                  style: const TextStyle(
                    fontSize: 10,
                    color: Color(0xFF64748B),
                  ),
                ),
              ],
            ),
          ],
        ),
      ),
    );
  }

  Widget _buildFilterChip(String label, String value, Color activeColor) {
    final isActive = _filterStatus == value;
    return FilterChip(
      label: Text(
        label,
        style: TextStyle(
          fontSize: 11,
          fontWeight: isActive ? FontWeight.w700 : FontWeight.w500,
          color: isActive ? Colors.white : const Color(0xFF475569),
        ),
      ),
      selected: isActive,
      onSelected: (_) => setState(() => _filterStatus = value),
      backgroundColor: Colors.white,
      selectedColor: activeColor,
      checkmarkColor: Colors.white,
      showCheckmark: false,
      shape: RoundedRectangleBorder(
        borderRadius: BorderRadius.circular(20),
        side: BorderSide(
          color: isActive ? activeColor : const Color(0xFFE2E8F0),
        ),
      ),
      padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 4),
    );
  }
}
