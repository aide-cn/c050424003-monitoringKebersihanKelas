import 'package:flutter/material.dart';
import 'jadwal_tugas_screen.dart';
import 'daftar_ruangan_mahasiswa_screen.dart';
import 'daftar_ruangan_dosen_screen.dart';
import 'profile_screen.dart';

class MainNavigationScreen extends StatefulWidget {
  final String role;
  const MainNavigationScreen({super.key, required this.role});

  @override
  State<MainNavigationScreen> createState() => _MainNavigationScreenState();
}

class _MainNavigationScreenState extends State<MainNavigationScreen> {
  int _selectedIndex = 0;
  late final List<Widget> _pages;

  @override
  void initState() {
    super.initState();
    _pages = [_buildHomeScreen(), ProfileScreen(role: widget.role)];
  }

  Widget _buildHomeScreen() {
    final String cleanRole = widget.role.toLowerCase().trim();
    if (cleanRole == 'petugas' || cleanRole == 'petugas_kebersihan') {
      return const JadwalTugasScreen();
    } else if (cleanRole == 'dosen') {
      return const DaftarRuanganDosenScreen();
    } else {
      return const DaftarRuanganScreen();
    }
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      body: IndexedStack(index: _selectedIndex, children: _pages),
      bottomNavigationBar: Container(
        decoration: const BoxDecoration(
          border: Border(top: BorderSide(color: Color(0xFFE2E8F0), width: 1)),
        ),
        child: BottomNavigationBar(
          currentIndex: _selectedIndex,
          onTap: (index) {
            setState(() {
              _selectedIndex = index;
            });
          },
          backgroundColor: Colors.white,
          selectedItemColor: const Color(0xFF4F46E5), // Modern Indigo
          unselectedItemColor: const Color(0xFF94A3B8), // slate-400
          selectedLabelStyle: const TextStyle(
            fontWeight: FontWeight.bold,
            fontSize: 12,
          ),
          unselectedLabelStyle: const TextStyle(fontSize: 12),
          elevation: 0,
          type: BottomNavigationBarType.fixed,
          items: const [
            BottomNavigationBarItem(
              icon: Icon(Icons.home_outlined),
              activeIcon: Icon(Icons.home_rounded),
              label: 'Beranda',
            ),
            BottomNavigationBarItem(
              icon: Icon(Icons.person_outline_rounded),
              activeIcon: Icon(Icons.person_rounded),
              label: 'Profil',
            ),
          ],
        ),
      ),
    );
  }
}
