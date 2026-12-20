<?
NameSpace WLib\UnitTest;
  $Loader->Load_Type('/UnitTest/Compare/Diff');

//****************************************************************
// Base comparer: the comparison protocol only.
//
//   Diff/IsEqual - compare two values (Diff always returns T_Diff;
//                  State=True means equal, State=Null is a warning,
//                  State=False is a difference)
//   _Diff        - overridden by each comparer in Compare/
//   T_Diff::Make - builds a T_Diff result
//   Format       - string form of a difference
//
// Rule tables (Types, Fields) live in Compare/T_Root, options in children.
//
// Static factories:
//   T_Compare::Number(['Delta'=>1e-6])
//   T_Compare::String(['CaseSensitive'=>False])
//   T_Compare::Array(), T_Compare::Object(['Identity'=>True])
//   T_Compare::Identity(), T_Compare::Any()
//   T_Compare::Call($CallBack), T_Compare::Cast('Int')
//   T_Compare::Root([...]) - configured comparer with the rule tables

Class T_Compare
{
  Function _Diff($Expected, $Actual, String $Path, Array &$Seen, Compare\T_Root $Root):Compare\T_Diff
  {
    If($Expected===$Actual)
      Return Compare\T_Diff::Equal();
    Return Compare\T_Diff::Make($Path, $Expected, $Actual, 'values differ');
  }

  Function Diff($Expected, $Actual, String $Path=''):Compare\T_Diff
  {
    $Seen=[];
    $Root=$this InstanceOf Compare\T_Root? $this:Compare\T_Root::Default();
    Return $this->_Compare($Expected, $Actual, $Path, $Seen, $Root);
  }

  // Every value comparison goes through here: an expected T_Expect
  // object defines the comparison itself; otherwise the comparer runs.
  Function _Compare($Expected, $Actual, String $Path, Array &$Seen, Compare\T_Root $Root):Compare\T_Diff
  {
    If($Expected InstanceOf T_Expect)
      Return $Expected->Match($Actual, $Path, $Root);
    Return $this->_Diff($Expected, $Actual, $Path, $Seen, $Root);
  }

  Function IsEqual($Expected, $Actual, String $Path=''):Bool
  {
    Return $this->Diff($Expected, $Actual, $Path)->IsEqual();
  }

  // A leaf comparer is its own type/field comparer. T_Root overrides these
  // with the rule tables; nested lookup is inherited from here.
  Function ByType(String $Type):T_Compare { Return $this; }

  Function ByField(String $Name):T_Compare { Return $this; }

  Function ByPath(Array $Path):T_Compare
  {
    $Cmp=$this;
    ForEach($Path As $Key)
      $Cmp=$Cmp->ByField((String)$Key);
    Return $Cmp;
  }

  Function Format(Compare\T_Diff $Diff):String { Return $Diff->ToString(); }

  //****************************************************************
  // Static factories

  Static Function Number  (Array $Args=[]):Compare\T_Number  { Return New Compare\T_Number  ($Args); }
  Static Function String  (Array $Args=[]):Compare\T_String  { Return New Compare\T_String  ($Args); }
  Static Function Array   (Array $Args=[]):Compare\T_Array   { Return New Compare\T_Array   ($Args); }
  Static Function Object  (Array $Args=[]):Compare\T_Object  { Return New Compare\T_Object  ($Args); }

  Static Function Weak(T_Compare $Comparer):Compare\T_Weak { Return Compare\T_Weak::Get($Comparer); }

  Static Function Identity ():Compare\T_Identity { Return Compare\T_Root::DefaultTypes()['Identity' ]; }
  Static Function Any      ():Compare\T_Any      { Return Compare\T_Root::DefaultTypes()['Any'      ]; }
  Static Function Call(Callable $CallBack ):Compare\T_Call { Return New Compare\T_Call(['CallBack' =>$CallBack ]); }
  Static Function Cast(String   $Type     ):Compare\T_Cast { Return New Compare\T_Cast(['Type'     =>$Type     ]); }

  Static Function Root(Array $Args=[]):Compare\T_Root { Return $Args? New Compare\T_Root($Args):Compare\T_Root::Default(); }
}
